<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class EnforceAdminIpWhitelist
{
    public function handle(Request $request, Closure $next): Response
    {
        $rawList = trim((string) config('repository.admin_ip_whitelist', ''));
        if ($rawList === '') {
            return $next($request);
        }

        $allowed = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $rawList) ?: [])));
        if (empty($allowed)) {
            return $next($request);
        }

        $clientIp = (string) $request->ip();
        if (! IpUtils::checkIp($clientIp, $allowed)) {
            abort(403, 'Akses administrasi dibatasi berdasarkan IP.');
        }

        return $next($request);
    }
}
