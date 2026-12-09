<?php

namespace Tests\Feature;

use App\Database\Seeds\TiketinSeeder;
use App\Services\BookingService;
use App\Services\TicketService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class TiketinSystemTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TiketinSeeder::class);
    }

    private function sessionForEmail(string $email): array
    {
        $user = $this->db->table('users u')
            ->select('u.*, r.role_name')
            ->join('roles r', 'r.id = u.role_id', 'inner')
            ->where('u.email', $email)
            ->get()
            ->getRowArray();

        return [
            'user_id'    => (int) $user['id'],
            'name'       => (string) $user['name'],
            'email'      => (string) $user['email'],
            'role'       => (string) $user['role_name'],
            'status'     => (string) $user['status'],
            'isLoggedIn' => true,
        ];
    }

    public function testUat1And2RegistrationLoginAndRbac(): void
    {
        // UAT 1: Customer registrasi
        $this->post('/auth/register', [
            csrf_token()       => csrf_hash(),
            'name'             => 'Budi Peserta',
            'email'            => 'budi.peserta@example.com',
            'phone'            => '081299990000',
            'password'         => 'Rahasia123!',
            'password_confirm' => 'Rahasia123!',
        ])->assertRedirectTo('/login');

        $created = $this->db->table('users')->where('email', 'budi.peserta@example.com')->get()->getRowArray();
        $this->assertNotNull($created);

        // Login gagal dengan password salah
        $this->post('/auth/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'budi.peserta@example.com',
            'password'   => 'SalahPassword',
        ])->assertRedirect();

        // UAT 2: Login valid masuk dashboard customer
        $this->post('/auth/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'budi.peserta@example.com',
            'password'   => 'Rahasia123!',
        ])->assertRedirectTo('/customer/dashboard');

        // RBAC: Customer ditolak ke /admin/dashboard, Organizer ditolak ke /admin/users, Officer boleh ke /officer/checkin
        $this->withSession($this->sessionForEmail('customer@tiketin.id'))
            ->get('/admin/dashboard')
            ->assertRedirectTo('/');

        $this->withSession($this->sessionForEmail('organizer@tiketin.id'))
            ->get('/admin/users')
            ->assertRedirectTo('/');

        $this->withSession($this->sessionForEmail('officer@tiketin.id'))
            ->get('/officer/checkin')
            ->assertOK();
    }

    public function testUat3AdminCreatesEventAndTicketCategory(): void
    {
        $admin = $this->sessionForEmail('admin@tiketin.id');
        $cat   = $this->db->table('event_categories')->get()->getRowArray();

        $this->withSession($admin)->post('/admin/events', [
            csrf_token()  => csrf_hash(),
            'event_name'  => 'Workshop Keamanan Web 2026',
            'category_id' => $cat['id'],
            'event_date'  => date('Y-m-d', strtotime('+10 days')),
            'start_time'  => '09:00',
            'end_time'    => '16:00',
            'venue'       => 'Aula Informatika',
            'address'     => 'Jl. Teknik Kimia No. 1, Surabaya',
            'description' => 'Pelatihan OWASP Top 10 dan CI4 Security.',
            'status'      => 'published',
        ])->assertRedirectTo('/admin/events');

        $event = $this->db->table('events')->where('event_name', 'Workshop Keamanan Web 2026')->get()->getRowArray();
        $this->assertNotNull($event);

        $this->withSession($admin)->post('/admin/events/' . $event['id'] . '/tickets', [
            csrf_token()    => csrf_hash(),
            'ticket_name'   => 'VIP Workshop',
            'price'         => 250000,
            'quota'         => 20,
            'max_per_order' => 2,
        ])->assertRedirect();

        $tc = $this->db->table('ticket_categories')->where('event_id', $event['id'])->get()->getRowArray();
        $this->assertNotNull($tc);
        $this->assertSame(20, (int) $tc['quota']);
    }

    public function testUat4To9EndToEndBookingWebhookIdempotencyPdfAndQrCheckin(): void
    {
        $customer = $this->sessionForEmail('customer@tiketin.id');
        $officer  = $this->sessionForEmail('officer@tiketin.id');

        $event = $this->db->table('events')->where('slug', 'indonesia-web-cloud-summit-2026')->get()->getRowArray();
        $vip   = $this->db->table('ticket_categories')
            ->where('event_id', $event['id'])
            ->where('ticket_name', 'VIP')
            ->get()
            ->getRowArray();

        // UAT 4: Customer memesan 2 tiket VIP (2 * 250.000 + 5.000 admin fee = 505.000)
        $this->withSession($customer)->post('/customer/bookings', [
            csrf_token()     => csrf_hash(),
            'event_id'       => $event['id'],
            'qty'            => [$vip['id'] => 2],
            'attendee_name'  => 'Andra Pratama',
            'attendee_email' => 'customer@tiketin.id',
            'attendee_phone' => '081234567890',
        ])->assertRedirect();

        $booking = $this->db->table('bookings')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($booking);
        $this->assertSame('Pending', $booking['status']);
        $this->assertEquals(505000.0, (float) $booking['total_amount']);

        // Pastikan stok tereservasi
        $vipAfterBook = $this->db->table('ticket_categories')->where('id', $vip['id'])->get()->getRowArray();
        $this->assertSame(2, (int) $vipAfterBook['reserved_qty']);
        $this->assertSame(0, (int) $vipAfterBook['sold_qty']);

        // Customer membuat transaksi pembayaran
        $this->withSession($customer)->post('/customer/payments', [
            csrf_token()     => csrf_hash(),
            'booking_id'     => $booking['id'],
            'payment_method' => 'qris',
        ])->assertRedirect();

        $payment = $this->db->table('payments')->where('booking_id', $booking['id'])->get()->getRowArray();
        $this->assertNotNull($payment);

        // Security test: Webhook dengan signature tidak valid ditolak (401)
        $payload = json_encode([
            'payment_reference' => $payment['payment_reference'],
            'gateway_event_id'  => 'GW-EVT-001',
            'status'            => 'Paid',
            'amount'            => (float) $payment['amount'],
        ]);

        $this->withBody($payload)
            ->withHeaders(['Content-Type' => 'application/json', 'X-Tiketin-Signature' => 'invalid-sig'])
            ->post('/webhooks/payment')
            ->assertStatus(401);

        // UAT 5 & 7: Webhook dengan signature HMAC-SHA256 valid -> Paid + E-Ticket terbit
        $secret   = (string) (env('tiketin.webhookSecret') ?: 'tiketin-dev-webhook-secret-2026');
        $validSig = hash_hmac('sha256', $payload, $secret);

        $this->withBody($payload)
            ->withHeaders(['Content-Type' => 'application/json', 'X-Tiketin-Signature' => $validSig])
            ->post('/webhooks/payment')
            ->assertStatus(200);

        // Replay / Idempotency test: callback ulang tidak menerbitkan tiket ganda
        $this->withBody($payload)
            ->withHeaders(['Content-Type' => 'application/json', 'X-Tiketin-Signature' => $validSig])
            ->post('/webhooks/payment')
            ->assertStatus(200);

        $vipAfterPaid = $this->db->table('ticket_categories')->where('id', $vip['id'])->get()->getRowArray();
        $this->assertSame(0, (int) $vipAfterPaid['reserved_qty']);
        $this->assertSame(2, (int) $vipAfterPaid['sold_qty']);

        $tickets = $this->db->table('e_tickets')->get()->getResultArray();
        $this->assertCount(2, $tickets);
        $this->assertSame('Valid', $tickets[0]['status']);

        // Unduh E-Ticket PDF
        $pdfResp = $this->withSession($customer)->get('/customer/tickets/' . $tickets[0]['ticket_code'] . '/pdf');
        $pdfResp->assertOK();
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfResp->response()->getBody());

        // UAT 8: Petugas scan tiket valid -> Check-in berhasil
        $ticketService = new TicketService();
        $check1        = $ticketService->validateAndCheckIn($tickets[0]['qr_token'], $officer['user_id'], (int) $event['id'], 'officer');
        $this->assertTrue($check1['ok']);
        $this->assertSame('VALID', $check1['status_code']);

        // UAT 9: Petugas scan tiket yang sudah digunakan -> Sistem menolak
        $check2 = $ticketService->validateAndCheckIn($tickets[0]['qr_token'], $officer['user_id'], (int) $event['id'], 'officer');
        $this->assertFalse($check2['ok']);
        $this->assertSame('ALREADY_USED', $check2['status_code']);
    }

    public function testUat6ExpiredBookingReleasesReservedStock(): void
    {
        $customer = $this->sessionForEmail('customer@tiketin.id');
        $event    = $this->db->table('events')->where('slug', 'indonesia-web-cloud-summit-2026')->get()->getRowArray();
        $early    = $this->db->table('ticket_categories')
            ->where('event_id', $event['id'])
            ->where('ticket_name', 'Early Bird')
            ->get()
            ->getRowArray();

        $service = new BookingService();
        $res     = $service->createBooking(
            $customer['user_id'],
            (int) $event['id'],
            [(int) $early['id'] => 3],
            ['name' => 'Andra', 'email' => 'customer@tiketin.id', 'phone' => '081234567890']
        );
        $this->assertTrue($res['ok']);

        // Paksa expired_at ke masa lalu
        $this->db->table('bookings')
            ->where('id', $res['booking']['id'])
            ->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-5 minutes'))]);

        $released = $service->releaseExpiredBookings((int) $event['id']);
        $this->assertSame(1, $released);

        $bookingAfter = $this->db->table('bookings')->where('id', $res['booking']['id'])->get()->getRowArray();
        $earlyAfter   = $this->db->table('ticket_categories')->where('id', $early['id'])->get()->getRowArray();
        $this->assertSame('Expired', $bookingAfter['status']);
        $this->assertSame(0, (int) $earlyAfter['reserved_qty']);
    }

    public function testUat10AdminDownloadsPdfAndCsvReports(): void
    {
        $admin = $this->sessionForEmail('admin@tiketin.id');

        $pdf = $this->withSession($admin)->get('/admin/reports/pdf');
        $pdf->assertOK();
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdf->response()->getBody());

        $csv = $this->withSession($admin)->get('/admin/reports/csv');
        $csv->assertOK();
        $this->assertStringContainsString('Nama Acara', (string) $csv->response()->getBody());
    }
}
