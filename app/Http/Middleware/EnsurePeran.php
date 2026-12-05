<?php

namespace App\Http\Middleware;

use App\Exceptions\AturanBisnisException;
use Closure;
use Illuminate\Http\Request;

/** Pemakaian di route: ->middleware('peran:admin') atau 'peran:admin,pemilik' */
class EnsurePeran
{
    public function handle(Request $request, Closure $next, string ...$peran)
    {
        $pengguna = $request->user();

        if (! $pengguna || ! in_array($pengguna->peran, $peran, true)) {
            throw AturanBisnisException::tidakBerwenang('Peran Anda tidak memiliki akses ke endpoint ini.');
        }

        return $next($request);
    }
}