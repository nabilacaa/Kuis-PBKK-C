<?php

namespace App\Controllers;

use App\Services\TicketService;
use CodeIgniter\HTTP\RedirectResponse;

class ValidationController extends BaseController
{
    public function index(): string
    {
        $role   = (string) session()->get('role');
        $userId = (int) session()->get('user_id');
        $db     = \Config\Database::connect();

        // Daftar acara yang boleh divalidasi oleh user saat ini
        if ($role === 'admin') {
            $events = $db->table('events')->where('deleted_at IS NULL', null, false)->orderBy('event_date', 'DESC')->get()->getResultArray();
        } elseif ($role === 'organizer') {
            $events = $db->table('events')->where('organizer_id', $userId)->where('deleted_at IS NULL', null, false)->orderBy('event_date', 'DESC')->get()->getResultArray();
        } else {
            $events = $db->table('events e')
                ->select('e.*')
                ->join('event_officers eo', 'eo.event_id = e.id', 'inner')
                ->where('eo.officer_id', $userId)
                ->where('e.deleted_at IS NULL', null, false)
                ->orderBy('e.event_date', 'DESC')
                ->get()
                ->getResultArray();
        }

        $ciBuilder = $db->table('check_ins ci')
            ->select('ci.*, et.ticket_code, et.attendee_name, tc.ticket_name, e.event_name, u.name AS officer_name')
            ->join('e_tickets et', 'et.id = ci.e_ticket_id', 'inner')
            ->join('booking_items bi', 'bi.id = et.booking_item_id', 'inner')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id', 'inner')
            ->join('bookings b', 'b.id = bi.booking_id', 'inner')
            ->join('events e', 'e.id = b.event_id', 'inner')
            ->join('users u', 'u.id = ci.officer_id', 'inner');

        if ($role === 'officer') {
            $ciBuilder->where('ci.officer_id', $userId);
        } elseif ($role === 'organizer') {
            $ciBuilder->where('e.organizer_id', $userId);
        }

        $checkins = $ciBuilder->orderBy('ci.id', 'DESC')->limit(20)->get()->getResultArray();

        return view('officer/checkin', [
            'title'    => 'Validasi QR & Check-In – TIKETIN',
            'events'   => $events,
            'checkins' => $checkins,
            'result'   => session()->getFlashdata('scan_result'),
        ]);
    }

    public function scan(): RedirectResponse
    {
        $qrToken = trim((string) $this->request->getPost('qr_token'));
        $eventId = (int) $this->request->getPost('event_id');
        $userId  = (int) session()->get('user_id');
        $role    = (string) session()->get('role');

        $result = (new TicketService())->validateAndCheckIn(
            $qrToken,
            $userId,
            $eventId > 0 ? $eventId : null,
            $role
        );

        if ($result['ok']) {
            $this->logActivity('checkin', 'Check-in berhasil untuk tiket ' . ($result['ticket']['ticket_code'] ?? $qrToken));
        }

        $redirectUrl = $role === 'officer' ? '/officer/checkin' : '/admin/checkin';

        return redirect()->to($redirectUrl)->with('scan_result', $result);
    }
}
