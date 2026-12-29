<?php

namespace App\Requests;

use App\Enums\DocumentoExpediente;
use App\Enums\TipoLicencia;
use App\Enums\TipoVehiculo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class GuardarExpedienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->repartidor !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $pesado = TipoVehiculo::tryFrom((string) $this->string('tipo_vehiculo'))?->esPesado() ?? false;
        $licencias = array_filter(TipoLicencia::cases(), fn (TipoLicencia $l) => ! $pesado || $l->permitePesados());
        // Al corregir un expediente devuelto no hace falta volver a subir los archivos que ya están.
        $archivo = [$this->user()?->repartidor?->expediente ? 'nullable' : 'required', File::image()->max(2048)->types(['jpg', 'jpeg', 'png', 'webp'])];

        return [
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'after:1920-01-01', 'before_or_equal:'.now('America/Mexico_City')->subYears($pesado ? 21 : 18)->toDateString()],
            'tipo_licencia' => ['required', Rule::enum(TipoLicencia::class)->only($licencias)],
            'num_licencia' => ['required', 'string', 'max:30'],
            'licencia_vence' => ['required', 'date_format:Y-m-d', 'after:'.now('America/Mexico_City')->toDateString()],
            'anos_experiencia' => ['required', 'integer', 'min:'.($pesado ? 2 : 0), 'max:60'],
            'tipo_vehiculo' => ['required', Rule::enum(TipoVehiculo::class)],
            'placa' => ['required', 'string', 'max:20'],
            'capacidad_toneladas' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'conocimiento_rutas' => ['boolean'],
            'certificacion_carga' => ['boolean'],
            'certificacion_medica' => ['boolean'],
            'carta_no_antecedentes' => ['boolean'],
            'consentimiento' => ['accepted'],
            ...array_fill_keys(array_column(DocumentoExpediente::cases(), 'value'), $archivo),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha_nacimiento.before_or_equal' => 'Debes tener al menos 18 años, o 21 para vehículos pesados.',
            'tipo_licencia' => 'Los vehículos pesados requieren licencia E o Federal E.',
            'licencia_vence.after' => 'La licencia debe estar vigente.',
            'anos_experiencia.min' => 'Los vehículos pesados requieren al menos 2 años de experiencia.',
            'consentimiento.accepted' => 'Necesitamos tu autorización para revisar tus datos.',
        ];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $casillas = ['conocimiento_rutas', 'certificacion_carga', 'certificacion_medica', 'carta_no_antecedentes'];

        return [
            ...$this->safe()->except(['consentimiento', ...array_column(DocumentoExpediente::cases(), 'value')]),
            ...array_combine($casillas, array_map(fn (string $c) => $this->boolean($c), $casillas)),
        ];
    }

    /** @return array<string, UploadedFile> */
    public function archivos(): array
    {
        return array_filter($this->safe()->only(array_column(DocumentoExpediente::cases(), 'value')));
    }
}
