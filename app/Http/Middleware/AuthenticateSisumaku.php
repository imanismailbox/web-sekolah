<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AuthenticateSisumaku extends Authenticate
{
    /** @param list<string> $guards */
    protected function authenticate(mixed $request, array $guards): void
    {
        try {
            parent::authenticate($request, $guards);
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 403) {
                throw $exception;
            }

            abort(403, 'Akun yang sedang aktif tidak punya akses ke Sisumaku. Silakan logout dulu dari panel utama, lalu login dengan akun Sisumaku.');
        }
    }
}
