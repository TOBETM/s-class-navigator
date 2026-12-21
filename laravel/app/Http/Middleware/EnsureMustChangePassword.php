<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMustChangePassword
{
    /**
     * Force-change page only makes sense while the initial password is still set.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->must_change_password) {
            return redirect()->to($user->isAdmin() ? route('admin.dashboard') : route('student.dashboard'));
        }

        return $next($request);
    }
}
