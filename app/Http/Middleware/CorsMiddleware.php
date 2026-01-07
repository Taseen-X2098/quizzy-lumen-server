<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

function corsResponse($body, $status = 200)
{
    return response($body, $status, CorsMiddleware::$headers);
}

class CorsMiddleware
{
    static array $headers = [
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => '*',
        'Access-Control-Allow-Headers' => '*',
    ];

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('OPTIONS')) return response('', 200, self::$headers);
        $content = json_decode($request->getContent(), true);
        if(is_array($content))
            $request->request->add(json_decode($request->getContent(), true));
        return $next($request)->withHeaders(self::$headers);
    }
}
