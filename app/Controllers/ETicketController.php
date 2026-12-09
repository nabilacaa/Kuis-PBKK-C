<?php

namespace App\Controllers;

use App\Services\QRCodeService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

class ETicketController extends BaseController
{
    public function index(): string
    {
        $userId = (int) session()->get('user_id');
        $db     = \Config\Database::connect();

        $tickets = $db->table('e_tickets et')
            ->select('et.*, bi.unit_price, tc.ticket_name, b.booking_code, e.event_name, e.event_date, e.start_time, e.end_time, e.venue, e.address')
            ->join('booking_items bi', 'bi.id = et.booking_item_id', 'inner')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id', 'inner')
            ->join('bookings b', 'b.id = bi.booking_id', 'inner')
            ->join('events e', 'e.id = b.event_id', 'inner')
            ->where('b.user_id', $userId)
            ->orderBy('et.id', 'DESC')
            ->get()
            ->getResultArray();

        $qrService = new QRCodeService();
        foreach ($tickets as &$t) {
            $t['qr_svg'] = $qrService->renderSvg((string) $t['qr_token'], 150);
        }

        return view('customer/tickets', [
            'title'   => 'Tiket Saya (E-Ticket) – TIKETIN',
            'tickets' => $tickets,
        ]);
    }

    public function downloadPdf(string $code): ResponseInterface
    {
        $userId = (int) session()->get('user_id');
        $role   = (string) session()->get('role');
        $db     = \Config\Database::connect();

        $builder = $db->table('e_tickets et')
            ->select('et.*, tc.ticket_name, b.booking_code, b.user_id, e.event_name, e.event_date, e.start_time, e.end_time, e.venue, e.address')
            ->join('booking_items bi', 'bi.id = et.booking_item_id', 'inner')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id', 'inner')
            ->join('bookings b', 'b.id = bi.booking_id', 'inner')
            ->join('events e', 'e.id = b.event_id', 'inner')
            ->where('et.ticket_code', $code);

        if ($role === 'customer') {
            $builder->where('b.user_id', $userId);
        }

        $ticket = $builder->get()->getRowArray();
        if (! is_array($ticket)) {
            throw PageNotFoundException::forPageNotFound('E-Ticket tidak ditemukan.');
        }

        $lines = [
            '==================================================================',
            'Nomor Tiket   : ' . $ticket['ticket_code'],
            'Kode Booking  : ' . $ticket['booking_code'],
            'Status Tiket  : ' . $ticket['status'],
            '------------------------------------------------------------------',
            'Acara         : ' . $ticket['event_name'],
            'Kategori      : ' . $ticket['ticket_name'],
            'Tanggal       : ' . $ticket['event_date'] . ' (' . $ticket['start_time'] . ' - ' . $ticket['end_time'] . ')',
            'Lokasi        : ' . $ticket['venue'],
            'Alamat        : ' . $ticket['address'],
            '------------------------------------------------------------------',
            'Nama Peserta  : ' . $ticket['attendee_name'],
            'Email Peserta : ' . $ticket['attendee_email'],
            'Diterbitkan   : ' . $ticket['issued_at'],
            '------------------------------------------------------------------',
            'QR Token (Verifikasi Check-In):',
            substr((string) $ticket['qr_token'], 0, 32),
            substr((string) $ticket['qr_token'], 32),
            '==================================================================',
            'Tunjukkan dokumen ini kepada Ticket Officer saat registrasi ulang.',
        ];

        $pdfBinary = (new QRCodeService())->buildSimplePdf('TIKETIN E-TICKET', $lines);

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $ticket['ticket_code'] . '.pdf"')
            ->setBody($pdfBinary);
    }

    public function adminIndex(): string
    {
        $role   = (string) session()->get('role');
        $userId = (int) session()->get('user_id');

        $builder = \Config\Database::connect()->table('e_tickets et')
            ->select('et.*, tc.ticket_name, b.booking_code, e.event_name')
            ->join('booking_items bi', 'bi.id = et.booking_item_id', 'inner')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id', 'inner')
            ->join('bookings b', 'b.id = bi.booking_id', 'inner')
            ->join('events e', 'e.id = b.event_id', 'inner');

        if ($role === 'organizer') {
            $builder->where('e.organizer_id', $userId);
        }

        $tickets = $builder->orderBy('et.id', 'DESC')->get()->getResultArray();

        return view('admin/tickets/list', [
            'title'   => 'Data E-Ticket – TIKETIN',
            'tickets' => $tickets,
        ]);
    }
}
