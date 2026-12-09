<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn')) {
            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return service('response')->setStatusCode(401)->setJSON([
                    'ok'      => false,
                    'message' => 'Silakan login terlebih dahulu.',
                ]);
            }

            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $userRole = strtolower((string) $session->get('role'));
        $allowed  = array_map(static fn ($r): string => strtolower((string) $r), is_array($arguments) ? $arguments : []);

        if ($allowed !== [] && ! in_array($userRole, $allowed, true)) {
            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return service('response')->setStatusCode(403)->setJSON([
                    'ok'      => false,
                    'message' => 'Anda tidak memiliki hak akses untuk fitur ini.',
                ]);
            }

            return redirect()->to('/')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
