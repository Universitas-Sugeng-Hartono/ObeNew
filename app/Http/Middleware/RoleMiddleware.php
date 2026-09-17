<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!session()->has('siakad_token')) {
            return redirect('/')->with('error', 'Silakan login terlebih dahulu.');
        }

        $userRole = session('siakad_user_role');

        $roleMap = [
            'admin' => [1, 2, 3, 12],
            'dekan' => [17],
            'prodi' => [4, 7],
            'dosen' => [5],
        ];

        $allowed = false;
        foreach ($roles as $role) {
            $roleLower = strtolower($role);
            if (isset($roleMap[$roleLower]) && in_array($userRole, $roleMap[$roleLower])) {
                $allowed = true;
                break;
            }
            if ($userRole == $role) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
