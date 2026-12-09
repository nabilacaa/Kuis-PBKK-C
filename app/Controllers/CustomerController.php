<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;
use App\Services\BookingService;
use CodeIgniter\HTTP\RedirectResponse;

class CustomerController extends BaseController
{
    public function index(): string
    {
        (new BookingService())->releaseExpiredBookings();

        $userId = (int) session()->get('user_id');
        $db     = \Config\Database::connect();

        $bookings = $db->table('bookings b')
            ->select('b.*, e.event_name, e.event_date, e.venue')
            ->join('events e', 'e.id = b.event_id', 'inner')
            ->where('b.user_id', $userId)
            ->orderBy('b.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $totalBookings = $db->table('bookings')->where('user_id', $userId)->countAllResults();
        $paidBookings  = $db->table('bookings')->where('user_id', $userId)->where('status', 'Paid')->countAllResults();
        $activeTickets = $db->table('e_tickets et')
            ->join('booking_items bi', 'bi.id = et.booking_item_id', 'inner')
            ->join('bookings b', 'b.id = bi.booking_id', 'inner')
            ->where('b.user_id', $userId)
            ->where('et.status', 'Valid')
            ->countAllResults();

        return view('customer/dashboard', [
            'title'         => 'Dashboard Customer – TIKETIN',
            'bookings'      => $bookings,
            'totalBookings' => $totalBookings,
            'paidBookings'  => $paidBookings,
            'activeTickets' => $activeTickets,
        ]);
    }

    public function profile(): string
    {
        $userId = (int) session()->get('user_id');
        $user   = (new UserModel())->find($userId);
        $logs   = (new ActivityLogModel())->where('user_id', $userId)->orderBy('id', 'DESC')->limit(10)->findAll();

        return view('customer/profile', [
            'title' => 'Profil Saya – TIKETIN',
            'user'  => $user,
            'logs'  => $logs,
        ]);
    }

    public function updateProfile(): RedirectResponse
    {
        $rules = [
            'name'  => 'required|min_length[3]|max_length[120]',
            'phone' => 'permit_empty|max_length[30]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId    = (int) session()->get('user_id');
        $userModel = new UserModel();
        $user      = $userModel->find($userId);
        $newName   = trim((string) $this->request->getPost('name'));

        $data = [
            'name'  => $newName,
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
        ];

        $newPassword = (string) $this->request->getPost('new_password');
        if ($newPassword !== '') {
            $oldPassword = (string) $this->request->getPost('old_password');
            if (! password_verify($oldPassword, (string) $user['password'])) {
                return redirect()->back()->with('error', 'Password lama tidak sesuai.');
            }
            if (mb_strlen($newPassword) < 8) {
                return redirect()->back()->with('error', 'Password baru minimal 8 karakter.');
            }
            $data['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $userModel->update($userId, $data);
        session()->set('name', $newName);
        $this->logActivity('update_profile', 'Memperbarui profil akun');

        return redirect()->to('/customer/profile')->with('success', 'Profil berhasil diperbarui.');
    }
}
