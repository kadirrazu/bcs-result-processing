<?php

namespace App\Http\Middleware;

use App\Support\Examinations\ExaminationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureNonCadreEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app(ExaminationContext::class)->current()?->hasNonCadreProcessing(), 404);

        return $next($request);
    }
}
