<?php

namespace SpbeBali\Changelog\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use SpbeBali\Changelog\Changelog;

class Authorize
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(Changelog::check($request), 403);

        return $next($request);
    }
}
