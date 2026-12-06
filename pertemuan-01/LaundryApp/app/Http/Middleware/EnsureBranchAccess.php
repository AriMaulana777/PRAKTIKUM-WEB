<?php

namespace App\Http\Middleware;

use App\Services\BranchContext;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lapis pengaman branch scope (Pertemuan 1): dijalankan setelah SetActiveBranch.
 * 1. Cabang aktif harus milik user (owner: semua cabang).
 * 2. Setiap model pada URL yang punya kolom branch_id (order, komplain, dst.) harus berasal dari
 *    cabang yang boleh diakses user, sehingga data cabang lain tidak bisa dibuka dengan menebak URL.
 */
class EnsureBranchAccess
{
    public function __construct(private BranchContext $branchContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $active = $this->branchContext->id();
        abort_unless($active && $user->hasBranchAccess($active), 403, 'Cabang aktif tidak valid untuk akun Anda.');

        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof Model
                && array_key_exists('branch_id', $parameter->getAttributes())
                && !$user->hasBranchAccess((int) $parameter->getAttribute('branch_id'))) {
                abort(403, 'Anda tidak memiliki akses ke data cabang tersebut.');
            }
        }

        return $next($request);
    }
}
