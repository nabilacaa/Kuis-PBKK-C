<?php

namespace App\Services;

use App\Models\PaymentLogModel;
use App\Models\PaymentModel;
use CodeIgniter\Database\BaseConnection;

class PaymentService
{
    public const ALLOWED_METHODS = [
        'virtual_account' => 'Virtual Account',
        'qris'            => 'QRIS',
        'e_wallet'        => 'E-Wallet',
        'bank_transfer'   => 'Transfer Bank',
        'manual'          => 'Konfirmasi Manual',
    ];

    private BaseConnection $db;
    private TicketService $ticketService;
    private BookingService $bookingService;

    public function __construct()
    {
        $this->db             = \Config\Database::connect();
        $this->ticketService  = new TicketService();
        $this->bookingService = new BookingService();
    }

    /**
     * Membuat transaksi pembayaran untuk booking Pending.
     *
     * @return array{ok: bool, message: string, payment?: array<string, mixed>}
     */
    public function createPayment(int $bookingId, int $userId, string $method, ?string $proofFile = null): array
    {
        $this->bookingService->releaseExpiredBookings();

        if (! array_key_exists($method, self::ALLOWED_METHODS)) {
            return ['ok' => false, 'message' => 'Metode pembayaran tidak valid.'];
        }

        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        if (! is_array($booking) || (int) $booking['user_id'] !== $userId) {
            return ['ok' => false, 'message' => 'Booking tidak ditemukan.'];
        }

        if ($booking['status'] !== 'Pending') {
            return ['ok' => false, 'message' => 'Booking berstatus ' . $booking['status'] . ' tidak dapat dibayar.'];
        }

        $paymentModel = new PaymentModel();
        $reference    = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

        $paymentId = $paymentModel->insert([
            'booking_id'        => $bookingId,
            'payment_reference' => $reference,
            'payment_method'    => $method,
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'Pending',
            'proof_file'        => $proofFile,
            'created_at'        => date('Y-m-d H:i:s'),
        ], true);

        return [
            'ok'      => true,
            'message' => 'Transaksi pembayaran ' . $reference . ' berhasil dibuat.',
            'payment' => $paymentModel->find($paymentId),
        ];
    }

    /**
     * Memverifikasi pembayaran secara idempotent: memindahkan reserved -> sold dan menerbitkan e-ticket.
     *
     * @return array{ok: bool, message: string, idempotent?: bool}
     */
    public function markAsPaid(
        int $paymentId,
        ?string $gatewayEventId = null,
        ?string $rawPayload = null,
        bool $signatureValid = true
    ): array {
        $now = date('Y-m-d H:i:s');

        if ($gatewayEventId !== null) {
            $dup = $this->db->table('payment_logs')->where('gateway_event_id', $gatewayEventId)->get()->getRowArray();
            if (is_array($dup)) {
                return ['ok' => true, 'message' => 'Callback sudah diproses sebelumnya (idempotent).', 'idempotent' => true];
            }
        }

        $this->db->transBegin();

        try {
            $payment = $this->db->table('payments')->where('id', $paymentId)->get()->getRowArray();
            if (! is_array($payment)) {
                throw new \RuntimeException('Data pembayaran tidak ditemukan.');
            }

            if ($this->db->DBDriver === 'MySQLi') {
                $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$payment['booking_id']])->getRowArray();
            } else {
                $booking = $this->db->table('bookings')->where('id', $payment['booking_id'])->get()->getRowArray();
            }

            if (! is_array($booking)) {
                throw new \RuntimeException('Booking terkait tidak ditemukan.');
            }

            // Idempotency: jika booking sudah Paid, jangan kurangi stok / terbitkan tiket ulang
            if ($booking['status'] === 'Paid') {
                $this->logCallback($paymentId, $gatewayEventId, $rawPayload ?? '{}', $signatureValid, $now);
                $this->db->transCommit();

                return ['ok' => true, 'message' => 'Booking sudah berstatus Paid.', 'idempotent' => true];
            }

            if ($booking['status'] !== 'Pending') {
                throw new \RuntimeException('Transisi status tidak sah dari ' . $booking['status'] . ' ke Paid.');
            }

            $items = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray();
            foreach ($items as $item) {
                if ($this->db->DBDriver === 'MySQLi') {
                    $tc = $this->db->query('SELECT * FROM ticket_categories WHERE id = ? FOR UPDATE', [$item['ticket_category_id']])->getRowArray();
                } else {
                    $tc = $this->db->table('ticket_categories')->where('id', $item['ticket_category_id'])->get()->getRowArray();
                }

                if (is_array($tc)) {
                    $qty         = (int) $item['quantity'];
                    $newReserved = max(0, (int) $tc['reserved_qty'] - $qty);
                    $newSold     = (int) $tc['sold_qty'] + $qty;

                    $this->db->table('ticket_categories')->where('id', $tc['id'])->update([
                        'reserved_qty' => $newReserved,
                        'sold_qty'     => $newSold,
                        'updated_at'   => $now,
                    ]);
                }
            }

            $this->db->table('payments')->where('id', $paymentId)->update([
                'payment_status' => 'Paid',
                'paid_at'        => $now,
            ]);

            $this->db->table('bookings')->where('id', $booking['id'])->update([
                'status'     => 'Paid',
                'updated_at' => $now,
            ]);

            $this->ticketService->issueTicketsForBooking((int) $booking['id']);
            $this->logCallback($paymentId, $gatewayEventId, $rawPayload ?? json_encode(['status' => 'Paid']), $signatureValid, $now);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyelesaikan verifikasi pembayaran.');
            }

            $this->db->transCommit();

            return ['ok' => true, 'message' => 'Pembayaran terverifikasi dan E-Ticket berhasil diterbitkan.'];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Memproses webhook callback dari payment gateway dengan verifikasi HMAC-SHA256.
     *
     * @param array<string, mixed> $payload
     *
     * @return array{ok: bool, status: int, message: string}
     */
    public function handleWebhook(string $rawBody, array $payload, string $signatureHeader): array
    {
        $secret   = (string) (env('tiketin.webhookSecret') ?: 'tiketin-dev-webhook-secret-2026');
        $expected = hash_hmac('sha256', $rawBody, $secret);
        $validSig = $signatureHeader !== '' && hash_equals($expected, $signatureHeader);

        $reference      = trim((string) ($payload['payment_reference'] ?? ''));
        $gatewayEventId = trim((string) ($payload['gateway_event_id'] ?? '')) ?: null;
        $status         = trim((string) ($payload['status'] ?? ''));
        $amount         = (float) ($payload['amount'] ?? 0);

        $payment = $this->db->table('payments')->where('payment_reference', $reference)->get()->getRowArray();
        if (! is_array($payment)) {
            return ['ok' => false, 'status' => 404, 'message' => 'Referensi pembayaran tidak ditemukan.'];
        }

        if (! $validSig) {
            $this->logCallback((int) $payment['id'], null, $rawBody, false, date('Y-m-d H:i:s'));

            return ['ok' => false, 'status' => 401, 'message' => 'Signature webhook tidak valid.'];
        }

        if (abs((float) $payment['amount'] - $amount) > 0.01) {
            $this->logCallback((int) $payment['id'], null, $rawBody, true, date('Y-m-d H:i:s'));

            return ['ok' => false, 'status' => 422, 'message' => 'Nominal pembayaran tidak sesuai dengan tagihan booking.'];
        }

        if ($status === 'Paid') {
            $res = $this->markAsPaid((int) $payment['id'], $gatewayEventId, $rawBody, true);

            return ['ok' => $res['ok'], 'status' => $res['ok'] ? 200 : 422, 'message' => $res['message']];
        }

        if (in_array($status, ['Failed', 'Expired'], true)) {
            $this->db->table('payments')->where('id', $payment['id'])->update(['payment_status' => $status]);
            $this->logCallback((int) $payment['id'], $gatewayEventId, $rawBody, true, date('Y-m-d H:i:s'));
            if ($status === 'Expired') {
                $this->bookingService->cancelBooking((int) $payment['booking_id'], 0, true);
            }

            return ['ok' => true, 'status' => 200, 'message' => 'Status pembayaran diperbarui menjadi ' . $status . '.'];
        }

        return ['ok' => false, 'status' => 422, 'message' => 'Status callback tidak dikenali.'];
    }

    private function logCallback(int $paymentId, ?string $gatewayEventId, string $payload, bool $sigValid, string $now): void
    {
        (new PaymentLogModel())->insert([
            'payment_id'       => $paymentId,
            'gateway_event_id' => $gatewayEventId,
            'payload'          => $payload,
            'signature_valid'  => $sigValid ? 1 : 0,
            'processed_at'     => $now,
        ]);
    }
}
