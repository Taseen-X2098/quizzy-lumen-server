<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\User;
use Illuminate\Http\Request;

class ShadowAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->input('Authorization', null) == null) return corsResponse('token is required', 400);

        $user_id = null;
        $f = function () use ($request, &$user_id, &$f) {
            try {
                $user_id = User::getUserId($request->input('Authorization'));
            } catch (\PDOException $e) {
                if ($e->getCode() == 1226) {
                    sleep(2);
                    $f();
                }
            }
        };
        $f();

        if ($user_id == null) return corsResponse('User not found', 400);
        $request->attributes->add(['user_id' => $user_id]);

        if ($user_id == null) return corsResponse('invalid token', 400);
        return $next($request);
    }
}
