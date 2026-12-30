<?php

namespace App\Models;

use App\Enums\EstadoCuenta;
use App\Enums\Rol as RolEnum;
use App\Notifications\RestablecerContrasena;
use App\Notifications\VerificarCorreo;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * `rol_id` y `estado` quedan fuera de Fillable a propósito: un formulario
 * nunca debe poder elevar privilegios ni reactivar una cuenta.
 *
 * @property int $id
 * @property RolEnum $rol_id
 * @property EstadoCuenta $estado
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @return BelongsTo<Rol, $this> */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /** @return HasOne<Repartidor, $this> */
    public function repartidor(): HasOne
    {
        return $this->hasOne(Repartidor::class);
    }

    /** @return HasMany<Envio, $this> */
    public function envios(): HasMany
    {
        return $this->hasMany(Envio::class, 'cliente_id');
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerificarCorreo);
    }

    /** @param string $token */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new RestablecerContrasena($token));
    }

    public function esRol(RolEnum $rol): bool
    {
        return $this->rol_id === $rol;
    }

    public function tienePermiso(string $clave): bool
    {
        $this->loadMissing('rol.permisos');

        return (bool) $this->rol?->permisos->contains('clave', $clave);
    }

    /** @return list<string> */
    public function permisos(): array
    {
        if ($this->esRol(RolEnum::SuperAdmin)) {
            return array_values(Permiso::query()->orderBy('clave')->pluck('clave')->all());
        }
        $this->loadMissing('rol.permisos');

        return array_values($this->rol?->permisos->pluck('clave')->sort()->values()->all() ?? []);
    }

    public function esRepartidorActivo(): bool
    {
        return $this->esRol(RolEnum::Repartidor)
            && $this->estado === EstadoCuenta::Activo
            && $this->repartidor?->estado === EstadoCuenta::Activo;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol_id' => RolEnum::class,
            'estado' => EstadoCuenta::class,
        ];
    }
}
