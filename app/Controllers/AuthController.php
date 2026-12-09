<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function login(): string|RedirectResponse
    {
        if (session()->get('isLoggedIn')) {
            return $this->redirectByRole((string) session()->get('role'));
        }

        return view('auth/login', ['title' => 'Masuk – TIKETIN']);
    }

    public function processLogin(): RedirectResponse
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $user     = (new UserModel())->findByEmailWithRole($email);

        if ($user === null || ! password_verify($password, (string) $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang dinonaktifkan.');
        }

        session()->regenerate(true);
        session()->set([
            'user_id'    => (int) $user['id'],
            'name'       => (string) $user['name'],
            'email'      => (string) $user['email'],
            'role'       => (string) $user['role_name'],
            'status'     => (string) $user['status'],
            'isLoggedIn' => true,
        ]);

        $this->logActivity('login', 'User masuk ke sistem', (int) $user['id']);

        return $this->redirectByRole((string) $user['role_name']);
    }

    public function register(): string|RedirectResponse
    {
        if (session()->get('isLoggedIn')) {
            return $this->redirectByRole((string) session()->get('role'));
        }

        return view('auth/register', ['title' => 'Daftar Akun – TIKETIN']);
    }

    public function processRegister(): RedirectResponse
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|max_length[120]|is_unique[users.email]',
            'phone'            => 'required|min_length[8]|max_length[20]',
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customerRole = (new RoleModel())->where('role_name', 'customer')->first();
        if (! is_array($customerRole)) {
            return redirect()->back()->with('error', 'Role customer belum dikonfigurasi.');
        }

        $userModel = new UserModel();
        $userId    = $userModel->insert([
            'role_id'  => (int) $customerRole['id'],
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => trim((string) $this->request->getPost('phone')),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);

        $this->logActivity('register', 'Registrasi akun customer baru', (int) $userId);

        return redirect()->to('/login')->with('success', 'Registrasi berhasil! Silakan masuk dengan akun Anda.');
    }

    public function logout(): RedirectResponse
    {
        $this->logActivity('logout', 'User keluar dari sistem');
        session()->destroy();

        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem.');
    }

    public function forgotPassword(): string
    {
        return view('auth/forgot_password', ['title' => 'Reset Password – TIKETIN']);
    }

    public function processForgotPassword(): RedirectResponse
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user  = (new UserModel())->where('email', $email)->first();

        if (is_array($user)) {
            $token = bin2hex(random_bytes(16));
            (new UserModel())->update($user['id'], ['reset_token' => $token]);
            $this->logActivity('reset_password_request', 'Permintaan token reset password', (int) $user['id']);
        }

        return redirect()->to('/login')
            ->with('success', 'Jika email terdaftar, instruksi reset password telah dibuat.');
    }

    private function redirectByRole(string $role): RedirectResponse
    {
        return match ($role) {
            'admin', 'organizer' => redirect()->to('/admin/dashboard'),
            'officer'            => redirect()->to('/officer/checkin'),
            default              => redirect()->to('/customer/dashboard'),
        };
    }
}
