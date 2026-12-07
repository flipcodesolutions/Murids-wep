<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if (!$bearer) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $tokenPart = str_contains($bearer, '|') ? explode('|', $bearer, 2)[1] : $bearer;
        $hashed = hash('sha256', $tokenPart);

        $record = DB::table('personal_access_tokens')
            ->where('token', $hashed)
            ->first();

        if (!$record) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user = User::find($record->tokenable_id);
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
