<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['url', 'form', 'text'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
    }

    protected function logActivity(string $activity, string $description, ?int $userId = null): void
    {
        $uid = $userId ?? (session()->get('user_id') ? (int) session()->get('user_id') : null);
        if ($uid === null) {
            return;
        }

        try {
            (new ActivityLogModel())->insert([
                'user_id'     => $uid,
                'activity'    => $activity,
                'description' => $description,
                'ip_address'  => $this->request->getIPAddress(),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Jangan gagalkan flow utama jika logging gagal
        }
    }
}
