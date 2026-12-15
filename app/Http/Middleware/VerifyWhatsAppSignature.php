<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accept only webhooks signed by Meta: the X-Hub-Signature-256 header must be
 * the HMAC-SHA256 of the raw body with the app secret.
 */
class VerifyWhatsAppSignature
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.whatsapp.app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256');

        if ($secret === '' || ! hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
