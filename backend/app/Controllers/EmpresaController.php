<?php

namespace App\Controllers;

use App\Requests\GuardarEmpresaRequest;
use App\Services\MarcaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Ajustes de la empresa del subdominio. Sin empresa, todo responde 404. */
class EmpresaController extends Controller
{
    public function __construct(private readonly MarcaService $marca) {}

    public function show(): JsonResponse
    {
        Gate::authorize('sistema.empresa');

        return response()->json($this->marca->ajustes());
    }

    public function update(GuardarEmpresaRequest $request): Response
    {
        /** @var array{nombre: string, correo?: string|null, tarifas: array<string, mixed>} $datos */
        $datos = $request->safe()->except('logo');
        $this->marca->actualizar($datos, $request->file('logo'));

        return response()->noContent();
    }

    public function logo(): StreamedResponse
    {
        $ruta = $this->marca->rutaLogo();
        abort_unless($ruta !== null, 404);

        return Storage::disk('local')->response($ruta, headers: ['Cache-Control' => 'public, max-age=86400']);
    }
}
