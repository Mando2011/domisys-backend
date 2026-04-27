<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForceHttp
{
    public function handle(Request $request, Closure $next)
    {
        // Si la requête est HTTPS, on redirige vers HTTP
        if ($request->isSecure()) {
            $httpUrl = 'http://' . $request->getHttpHost() . $request->getRequestUri();
            return redirect()->to($httpUrl);
        }

        return $next($request);
    }
}
