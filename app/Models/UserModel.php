<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'role_id',
        'name',
        'email',
        'password',
        'phone',
        'status',
        'reset_token',
    ];

    public function findByEmailWithRole(string $email): ?array
    {
        $row = $this->db->table('users u')
            ->select('u.*, r.role_name')
            ->join('roles r', 'r.id = u.role_id', 'inner')
            ->where('u.email', strtolower(trim($email)))
            ->where('u.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllWithRoles(string $keyword = '', string $roleFilter = ''): array
    {
        $builder = $this->db->table('users u')
            ->select('u.*, r.role_name')
            ->join('roles r', 'r.id = u.role_id', 'inner')
            ->where('u.deleted_at IS NULL', null, false);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('u.name', $keyword)
                ->orLike('u.email', $keyword)
                ->groupEnd();
        }

        if ($roleFilter !== '') {
            $builder->where('r.role_name', $roleFilter);
        }

        return $builder->orderBy('u.id', 'DESC')->get()->getResultArray();
    }
}
