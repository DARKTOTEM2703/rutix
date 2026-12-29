<?php

namespace App\Acciones;

use App\Contratos\PasarelaPago;
use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Excepciones\ReglaDeNegocio;
use App\Models\Envio;

class IniciarPago
{
    public function __construct(private readonly PasarelaPago $pasarela) {}

    public function __invoke(Envio $envio): string
    {
        if ($envio->estado_pago === EstadoPago::Pagado) {
            throw new ReglaDeNegocio('Este envío ya está pagado.');
        }
        if ($envio->estado === EstadoEnvio::Cancelado) {
            throw new ReglaDeNegocio('No se puede pagar un envío cancelado.');
        }

        $sesion = $this->pasarela->crearSesion($envio);
        $envio->pagos()->create([
            'sesion_externa' => $sesion['id'],
            'monto_centavos' => $envio->costo_centavos,
            'moneda' => 'mxn',
        ]);

        return $sesion['url'];
    }
}
