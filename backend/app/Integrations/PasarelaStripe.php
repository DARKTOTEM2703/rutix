<?php

namespace App\Integrations;

use App\Models\Envio;
use App\Services\Pagos\PasarelaPago;
use App\Services\ReglaDeNegocio;
use Stripe\StripeClient;

class PasarelaStripe implements PasarelaPago
{
    public function __construct(private readonly ?string $secreto) {}

    public function crearSesion(Envio $envio): array
    {
        if (! $this->secreto) {
            throw new ReglaDeNegocio('El pago en línea no está configurado.');
        }

        $sesion = (new StripeClient($this->secreto))->checkout->sessions->create([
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
}
