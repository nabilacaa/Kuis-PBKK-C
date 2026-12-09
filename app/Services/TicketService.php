<?php

namespace App\Services;

use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventOfficerModel;
use CodeIgniter\Database\BaseConnection;

class TicketService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Menerbitkan e-ticket + QR token unik untuk setiap kuantitas tiket pada booking Paid (idempotent).
     *
     * @return list<array<string, mixed>>
     */
    public function issueTicketsForBooking(int $bookingId): array
    {
        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        if (! is_array($booking)) {
            return [];
        }

        $items        = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
        $eTicketModel = new ETicketModel();
        $issued       = [];
        $now          = date('Y-m-d H:i:s');

        foreach ($items as $item) {
            $existing = $eTicketModel->where('booking_item_id', $item['id'])->findAll();
            if ($existing !== []) {
                $issued = array_merge($issued, $existing);
                continue;
            }

            $qty = (int) $item['quantity'];
            for ($i = 0; $i < $qty; $i++) {
                $ticketCode = 'TKT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
                $qrToken    = bin2hex(random_bytes(32));

                $id = $eTicketModel->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => $ticketCode,
                    'attendee_name'   => (string) ($booking['attendee_name'] ?: 'Peserta'),
                    'attendee_email'  => (string) ($booking['attendee_email'] ?: ''),
                    'qr_token'        => $qrToken,
                    'status'          => 'Valid',
                    'issued_at'       => $now,
                ], true);

                $issued[] = $eTicketModel->find($id);
            }
        }

        return $issued;
    }

    /**
     * Memvalidasi QR Token dan melakukan check-in secara atomik agar tiket tidak dapat dipakai ulang.
     *
     * @return array{ok: bool, status_code: string, message: string, ticket?: array<string, mixed>}
     */
    public function validateAndCheckIn(
        string $qrToken,
        int $officerId,
        ?int $selectedEventId = null,
        string $actorRole = 'officer'
    ): array {
        $token = trim($qrToken);
        if ($token === '') {
            return ['ok' => false, 'status_code' => 'INVALID', 'message' => 'Token QR tidak boleh kosong.'];
        }

        $this->db->transBegin();

        try {
            if ($this->db->DBDriver === 'MySQLi') {
                $ticket = $this->db->query(
                    'SELECT et.*, bi.booking_id, bi.ticket_category_id, tc.ticket_name, b.booking_code, b.status AS booking_status, b.event_id, e.event_name, e.organizer_id, e.event_date, e.venue
                     FROM e_tickets et
                     INNER JOIN booking_items bi ON bi.id = et.booking_item_id
                     INNER JOIN ticket_categories tc ON tc.id = bi.ticket_category_id
                     INNER JOIN bookings b ON b.id = bi.booking_id
                     INNER JOIN events e ON e.id = b.event_id
                     WHERE et.qr_token = ? OR et.ticket_code = ?
                     FOR UPDATE',
                    [$token, $token]
                )->getRowArray();
            } else {
                $ticket = $this->db->table('e_tickets et')
                    ->select('et.*, bi.booking_id, bi.ticket_category_id, tc.ticket_name, b.booking_code, b.status AS booking_status, b.event_id, e.event_name, e.organizer_id, e.event_date, e.venue')
                    ->join('booking_items bi', 'bi.id = et.booking_item_id', 'inner')
                    ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id', 'inner')
                    ->join('bookings b', 'b.id = bi.booking_id', 'inner')
                    ->join('events e', 'e.id = b.event_id', 'inner')
                    ->groupStart()
                        ->where('et.qr_token', $token)
                        ->orWhere('et.ticket_code', $token)
                    ->groupEnd()
                    ->get()
                    ->getRowArray();
            }

            if (! is_array($ticket)) {
                $this->db->transRollback();

                return ['ok' => false, 'status_code' => 'NOT_FOUND', 'message' => 'Tiket tidak ditemukan atau kode QR tidak valid.'];
            }

            if ($selectedEventId !== null && $selectedEventId > 0 && (int) $ticket['event_id'] !== $selectedEventId) {
                $this->db->transRollback();

                return ['ok' => false, 'status_code' => 'WRONG_EVENT', 'message' => 'Tiket ini bukan untuk acara yang dipilih.', 'ticket' => $ticket];
            }

            // Otorisasi officer/organizer berdasarkan penugasan acara
            if ($actorRole === 'officer' && ! (new EventOfficerModel())->isAssigned((int) $ticket['event_id'], $officerId)) {
                $this->db->transRollback();

                return ['ok' => false, 'status_code' => 'FORBIDDEN', 'message' => 'Anda tidak ditugaskan pada acara ini.'];
            }

            if ($actorRole === 'organizer' && (int) $ticket['organizer_id'] !== $officerId) {
                $this->db->transRollback();

                return ['ok' => false, 'status_code' => 'FORBIDDEN', 'message' => 'Acara ini bukan kewenangan organizer Anda.'];
            }

            if ($ticket['booking_status'] !== 'Paid') {
                $this->db->transRollback();

                return ['ok' => false, 'status_code' => 'UNPAID', 'message' => 'Pembayaran tiket belum terverifikasi.', 'ticket' => $ticket];
            }

            if ($ticket['status'] === 'Used') {
                $this->db->transRollback();

                return ['ok' => false, 'status_code' => 'ALREADY_USED', 'message' => 'Tiket sudah pernah digunakan untuk check-in!', 'ticket' => $ticket];
            }

            if ($ticket['status'] !== 'Valid') {
                $this->db->transRollback();

                return ['ok' => false, 'status_code' => 'CANCELLED', 'message' => 'Tiket berstatus ' . $ticket['status'] . ' dan tidak berlaku.', 'ticket' => $ticket];
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('e_tickets')
                ->where('id', $ticket['id'])
                ->update(['status' => 'Used']);

            (new CheckInModel())->insert([
                'e_ticket_id'  => $ticket['id'],
                'officer_id'   => $officerId,
                'checkin_time' => $now,
                'status'       => 'CheckedIn',
            ]);

            $this->db->transCommit();

            $ticket['status']       = 'Used';
            $ticket['checkin_time'] = $now;

            return [
                'ok'          => true,
                'status_code' => 'VALID',
                'message'     => 'Check-in berhasil! Selamat datang, ' . $ticket['attendee_name'] . '.',
                'ticket'      => $ticket,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['ok' => false, 'status_code' => 'ERROR', 'message' => $e->getMessage()];
        }
    }
}
