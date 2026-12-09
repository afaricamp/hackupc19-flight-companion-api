<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\BoardingPass;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires a valid boarding pass as bearer token, and keeps it in the request
 * for the controller (see RecordGameRequest::boardingPass()).
 */
final class AuthenticateBoardingPass
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $boardingPass = is_string($token) && $token !== '' ? BoardingPass::findValid($token) : null;

        if ($boardingPass === null) {
            throw new AuthenticationException('Missing, invalid or expired boarding pass.');
        }

        $request->attributes->set(BoardingPass::class, $boardingPass);

        return $next($request);
    }
}
