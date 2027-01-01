<?php

namespace App\Http\Middleware;

use App\Services\SpecialBcs\SpecialBcs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureWrittenApplies
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(SpecialBcs::active(), 404, 'Written does not apply to a Special BCS.');

        return $next($request);
    }
}
