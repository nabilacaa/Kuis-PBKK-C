<?php

namespace App\Controllers;

use App\Services\BookingService;
use App\Services\ReportService;

class DashboardController extends BaseController
{
    public function admin(): string
    {
        (new BookingService())->releaseExpiredBookings();

        $role        = (string) session()->get('role');
        $organizerId = $role === 'organizer' ? (int) session()->get('user_id') : null;
        $stats       = (new ReportService())->getDashboardStats($organizerId);

        return view('admin/dashboard', [
            'title' => $role === 'organizer' ? 'Dashboard Organizer – TIKETIN' : 'Dashboard Admin – TIKETIN',
            'stats' => $stats,
        ]);
    }
}
