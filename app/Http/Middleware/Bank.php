<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Bank
{
    /**
     * Handle an incoming request for the blood bank portal.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('bank')->check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'data' => null,
                    'message' => __('messages.auth.unauthenticated'),
                ], 401);
            }

            return redirect()->route('bank.login');
        }

        return $next($request);
    }
}
