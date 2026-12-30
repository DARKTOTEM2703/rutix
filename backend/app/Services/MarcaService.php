<?php

namespace App\Services;

use App\Models\Empresa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Nombre, logo, correo y tarifas con los que se presenta y cobra cada empresa. */
class MarcaService
{
    public function __construct(private readonly ContextoEmpresa $contexto) {}

    /** Lo que ve cualquiera, con o sin sesión. */
    /** @return array{nombre: string, logo: string|null, seguro: float, urgente: float, configurable: bool} */
    public function publica(): array
    {
        $empresa = $this->contexto->actual();

        return [
            'nombre' => $empresa->nombre ?? (string) config('app.name'),
            // La versión evita que el navegador muestre el logo anterior.
            'logo' => $empresa?->logo ? '/api/marca/logo?v='.substr(md5($empresa->logo), 0, 8) : null,
            'seguro' => round(config('envios.tarifas.seguro') * 100, 2),
            'urgente' => round((config('envios.tarifas.recargo_urgente') - 1) * 100, 2),
            'configurable' => $empresa !== null,
        ];
    }

    /** @return array<string, mixed> */
    public function ajustes(): array
    {
        $empresa = $this->empresa();
        $t = config('envios.tarifas');

        return [
            'nombre' => $empresa->nombre,
            'correo' => $empresa->correo,
            'logo' => $this->publica()['logo'],
            'tarifas' => [
                'base' => $t['base'], 'por_km' => $t['por_km'], 'por_kg' => $t['por_kg'],
                'seguro' => $this->publica()['seguro'], 'urgente' => $this->publica()['urgente'],
                'factores' => $t['factor_paquete'],
            ],
        ];
    }

    /** @param array{nombre: string, correo?: string|null, tarifas: array<string, mixed>} $datos Ya validados por GuardarEmpresaRequest */
    public function actualizar(array $datos, ?UploadedFile $logo): void
    {
        $empresa = $this->empresa();
        $t = $datos['tarifas'];
        $anterior = $empresa->logo;
        $nuevo = $logo?->store('marca', 'local') ?: null;

        $empresa->update([
            'nombre' => $datos['nombre'],
            'correo' => $datos['correo'] ?? null,
            'logo' => $nuevo ?? $anterior,
            'tarifas' => [
                'base' => (float) $t['base'], 'por_km' => (float) $t['por_km'], 'por_kg' => (float) $t['por_kg'],
                'seguro' => (float) $t['seguro'] / 100, 'recargo_urgente' => 1 + (float) $t['urgente'] / 100,
                'factor_paquete' => array_map('floatval', $t['factores']),
            ],
        ]);

        if ($nuevo && $anterior) {
            Storage::disk('local')->delete($anterior);
        }
    }

    /** Ruta del logo en el disco privado de la empresa, o null. */
    public function rutaLogo(): ?string
    {
        $ruta = $this->contexto->actual()?->logo;

        return $ruta && Storage::disk('local')->exists($ruta) ? $ruta : null;
    }

    private function empresa(): Empresa
    {
        return $this->contexto->actual() ?? abort(404);
    }
}
