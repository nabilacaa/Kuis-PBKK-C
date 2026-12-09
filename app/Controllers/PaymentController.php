<?php

namespace App\Controllers;

use App\Services\PaymentService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class PaymentController extends BaseController
{
    public function store(): RedirectResponse
    {
        $bookingId = (int) $this->request->getPost('booking_id');
        $method    = trim((string) $this->request->getPost('payment_method'));
        $userId    = (int) session()->get('user_id');

        $result = (new PaymentService())->createPayment($bookingId, $userId, $method);
        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        $payment = $result['payment'];
        $this->logActivity('create_payment', 'Membuat pembayaran ' . $payment['payment_reference']);

        return redirect()->back()->with('success', $result['message']);
    }

    public function index(): string
    {
        $role   = (string) session()->get('role');
        $userId = (int) session()->get('user_id');

        $builder = \Config\Database::connect()->table('payments p')
            ->select('p.*, b.booking_code, b.status AS booking_status, e.event_name, u.name AS customer_name')
            ->join('bookings b', 'b.id = p.booking_id', 'inner')
            ->join('events e', 'e.id = b.event_id', 'inner')
            ->join('users u', 'u.id = b.user_id', 'inner');

        if ($role === 'organizer') {
            $builder->where('e.organizer_id', $userId);
        }

        $payments = $builder->orderBy('p.id', 'DESC')->get()->getResultArray();

        return view('admin/payments/index', [
            'title'    => 'Data Pembayaran – TIKETIN',
            'payments' => $payments,
        ]);
    }

    public function verify(int $id): RedirectResponse
    {
        $role   = (string) session()->get('role');
        $userId = (int) session()->get('user_id');

        $payment = \Config\Database::connect()->table('payments p')
            ->select('p.*, e.organizer_id')
            ->join('bookings b', 'b.id = p.booking_id', 'inner')
            ->join('events e', 'e.id = b.event_id', 'inner')
            ->where('p.id', $id)
            ->get()
            ->getRowArray();

        if (! is_array($payment) || ($role === 'organizer' && (int) $payment['organizer_id'] !== $userId)) {
            return redirect()->to('/admin/payments')->with('error', 'Data pembayaran tidak ditemukan.');
        }

        $res = (new PaymentService())->markAsPaid($id, 'MANUAL-' . $id . '-' . time(), json_encode(['verified_by' => $userId]), true);
        if (! $res['ok']) {
            return redirect()->back()->with('error', $res['message']);
        }

        $this->logActivity('verify_payment', 'Memverifikasi pembayaran ' . $payment['payment_reference']);

        return redirect()->back()->with('success', $res['message']);
    }

    /**
     * Simulasi pembayaran sandbox untuk demo lokal customer.
     */
    public function simulatePay(string $reference): RedirectResponse
    {
        $userId  = (int) session()->get('user_id');
        $payment = \Config\Database::connect()->table('payments p')
            ->select('p.*, b.user_id, b.booking_code')
            ->join('bookings b', 'b.id = p.booking_id', 'inner')
            ->where('p.payment_reference', $reference)
            ->where('b.user_id', $userId)
            ->get()
            ->getRowArray();

        if (! is_array($payment)) {
            return redirect()->back()->with('error', 'Referensi pembayaran tidak ditemukan.');
        }

        $res = (new PaymentService())->markAsPaid(
            (int) $payment['id'],
            'SANDBOX-' . $payment['payment_reference'],
            json_encode(['source' => 'sandbox_simulator', 'reference' => $reference]),
            true
        );

        if (! $res['ok']) {
            return redirect()->back()->with('error', $res['message']);
        }

        $this->logActivity('sandbox_payment', 'Simulasi pembayaran sukses ' . $reference);

        return redirect()->to('/customer/tickets')->with('success', $res['message']);
    }

    /**
     * Endpoint Webhook Payment Gateway (POST /webhooks/payment).
     */
    public function webhook(): ResponseInterface
    {
        $rawBody   = (string) $this->request->getBody();
        $payload   = json_decode($rawBody, true);
        if (! is_array($payload)) {
            $payload = $this->request->getPost() ?: [];
        }

        $signature = $this->request->getHeaderLine('X-Tiketin-Signature');
        $res       = (new PaymentService())->handleWebhook($rawBody, $payload, $signature);

        return $this->response->setStatusCode($res['status'])->setJSON($res);
    }
}
