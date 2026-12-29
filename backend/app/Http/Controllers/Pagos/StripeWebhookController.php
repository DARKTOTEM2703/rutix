<?php

namespace App\Http\Controllers\Pagos;

use App\Http\Controllers\Controller;
use App\Services\Pagos\PagoService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, PagoService $pagos): Response
    {
        $secreto = config('services.stripe.webhook_secret');
        if (! is_string($secreto) || $secreto === '') {
            Log::critical('STRIPE_WEBHOOK_SECRET no está configurado');

            return response('', 503);
        }

        try {
            $evento = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secreto);
        } catch (SignatureVerificationException|UnexpectedValueException) {
            return response('', 400);
        }

        if (in_array($evento->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            $sesion = $evento->data->object ?? null;
            if ($sesion instanceof Session && $sesion->payment_status === 'paid') {
                $pagos->confirmar($sesion->id, (int) $sesion->amount_total, (string) $sesion->currency);
            }
        }

        return response('', 200);
    }
}
