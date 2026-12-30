<?php

namespace App\Integrations;

use App\Models\Envio;
use App\Services\ReglaDeNegocio;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\ErrorObject;
use Stripe\Exception\ApiErrorException;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;

class PasarelaStripe implements PasarelaPago
{
    public function __construct(private readonly ?string $secreto) {}

    public function crearSesion(Envio $envio): array
    {
        $sesion = $this->cliente()->checkout->sessions->create([
            'mode' => 'payment',
            'allowed_payment_method_types' => ['card'],
            'customer_email' => $envio->contacto_email,
            'client_reference_id' => $envio->numero_rastreo,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'mxn',
                    'unit_amount' => $envio->costo_centavos,
                    'product_data' => ['name' => "Envío {$envio->numero_rastreo}"],
                ],
            ]],
            'success_url' => config('app.frontend_url')."/envios/{$envio->numero_rastreo}?pago=listo",
            'cancel_url' => config('app.frontend_url')."/envios/{$envio->numero_rastreo}",
        ]);

        return ['id' => $sesion->id, 'url' => (string) $sesion->url];
    }

    public function consultarSesion(string $id): array
    {
        try {
            $sesion = $this->cliente()->checkout->sessions->retrieve($id);
        } catch (ApiErrorException $e) {
            // Creada con otra cuenta o clave de Stripe: con la actual ya no se puede pagar.
            if ($e->getStripeCode() === ErrorObject::CODE_RESOURCE_MISSING) {
                return ['estado' => 'vencida', 'url' => null];
            }
            throw $this->sinVerificar($e);
        }

        return match ($sesion->status) {
            Session::STATUS_OPEN => ['estado' => 'abierta', 'url' => (string) $sesion->url],
            Session::STATUS_COMPLETE => ['estado' => 'completada', 'url' => null, ...($sesion->payment_status === Session::PAYMENT_STATUS_PAID
                ? ['pago' => ['centavos' => (int) $sesion->amount_total, 'moneda' => (string) $sesion->currency]] : [])],
            default => ['estado' => 'vencida', 'url' => null],
        };
    }

    public function cerrarSesion(string $id): void
    {
        try {
            $this->cliente()->checkout->sessions->expire($id);
        } catch (ApiErrorException $e) {
            // Incluye el caso de que el cliente termine de pagar justo antes del cierre.
            throw $this->sinVerificar($e);
        }
    }

    private function cliente(): StripeClient
    {
        if (! $this->secreto) {
            throw new ReglaDeNegocio('El pago en línea no está configurado.');
        }
        // Se llama con el envío bloqueado en la base: no debe esperar los 80 s predeterminados.
        CurlClient::instance()->setTimeout(15)->setConnectTimeout(5);

        return new StripeClient($this->secreto);
    }

    private function sinVerificar(ApiErrorException $e): ReglaDeNegocio
    {
        Log::warning('No se pudo verificar una sesión de Stripe', ['tipo' => $e::class, 'codigo' => $e->getStripeCode()]);

        return new ReglaDeNegocio('No se pudo verificar el pago en línea. Intenta de nuevo en un momento.');
    }
}
