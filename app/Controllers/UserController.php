<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class UserController extends BaseController
{
    public function index(): string
    {
        $keyword    = trim((string) $this->request->getGet('q'));
        $roleFilter = trim((string) $this->request->getGet('role'));

        return view('admin/users/index', [
            'title'      => 'Kelola Pengguna – TIKETIN',
            'users'      => (new UserModel())->getAllWithRoles($keyword, $roleFilter),
            'roles'      => (new RoleModel())->findAll(),
            'keyword'    => $keyword,
            'roleFilter' => $roleFilter,
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|max_length[120]|is_unique[users.email]',
            'role_id'  => 'required|integer|greater_than[0]',
            'password' => 'required|min_length[8]',
            'phone'    => 'permit_empty|max_length[30]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        (new UserModel())->insert([
            'role_id'  => (int) $this->request->getPost('role_id'),
            'name'     => $name,
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => trim((string) $this->request->getPost('phone')) ?: null,
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);

        $this->logActivity('create_user', 'Menambahkan pengguna: ' . $name);

        return redirect()->to('/admin/users')->with('success', 'Pengguna "' . $name . '" berhasil ditambahkan.');
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        if ($id === (int) session()->get('user_id')) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $model = new UserModel();
        $user  = $model->find($id);
        if (! is_array($user)) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $next = $user['status'] === 'active' ? 'inactive' : 'active';
        $model->update($id, ['status' => $next]);
        $this->logActivity('toggle_user_status', 'Mengubah status user #' . $id . ' menjadi ' . $next);

        return redirect()->to('/admin/users')->with('success', 'Status pengguna berhasil diubah menjadi ' . $next . '.');
    }

    public function delete(int $id): RedirectResponse
    {
        if ($id === (int) session()->get('user_id')) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        (new UserModel())->delete($id);
        $this->logActivity('delete_user', 'Menghapus (soft delete) user #' . $id);

        return redirect()->to('/admin/users')->with('success', 'Pengguna berhasil dihapus.');
    }
}
