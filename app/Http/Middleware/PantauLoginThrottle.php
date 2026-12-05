<?php

namespace App\Http\Middleware;

use App\Models\LogAktivitas;
use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class PantauLoginThrottle
{
    public function __construct(private ThrottleRequests $throttleRequests) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $this->throttleRequests->handle($request, $next, 5, 1, 'masuk');
        } catch (ThrottleRequestsException $exception) {
            $email = $request->input('email');
            $keterangan = 'Email: '.(is_string($email) ? $email : '(format tidak valid)');
            LogAktivitas::catat('login_gagal_dibatasi', $keterangan);

            throw $exception;
        }
    }
}
