<?php

namespace App\Models\Enums;

enum EstadoEnvio: string
{
    case Procesando = 'procesando';
    case RecibidoBodega = 'recibido_bodega';
    case CargadoCamion = 'cargado_camion';
    case EnTransito = 'en_transito';
    case EnRuta = 'en_ruta';
    case IntentoFallido = 'intento_fallido';
    case Entregado = 'entregado';
    case Cancelado = 'cancelado';

    /** @return list<self> */
    public function siguientes(): array
    {
        return match ($this) {
            self::Procesando => [self::RecibidoBodega, self::Cancelado],
            self::RecibidoBodega => [self::CargadoCamion, self::Cancelado],
            self::CargadoCamion => [self::EnTransito, self::RecibidoBodega],
            self::EnTransito => [self::EnRuta, self::Cancelado],
            self::EnRuta => [self::Entregado, self::IntentoFallido],
            self::IntentoFallido => [self::EnRuta, self::RecibidoBodega, self::Cancelado],
            self::Entregado, self::Cancelado => [],
        };
    }

    public function puedePasarA(self $destino): bool
    {
        return in_array($destino, $this->siguientes(), true);
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Procesando => 'Procesando',
            self::RecibidoBodega => 'Recibido en bodega',
            self::CargadoCamion => 'Cargado en camión',
            self::EnTransito => 'En tránsito',
            self::EnRuta => 'En ruta de entrega',
            self::IntentoFallido => 'Intento fallido',
            self::Entregado => 'Entregado',
            self::Cancelado => 'Cancelado',
        };
    }

    /** Traduce los textos libres que guardaba el sistema anterior. */
    public static function desdeLegado(string $texto): self
    {
        $t = mb_strtolower(trim($texto));

        return match (true) {
            $t === '' || $t === 'procesando' => self::Procesando,
            $t === 'recibido bodega' => self::RecibidoBodega,
            str_starts_with($t, 'cargado cami') => self::CargadoCamion,
            str_starts_with($t, 'en tr') => self::EnTransito,
            $t === 'en ruta' => self::EnRuta,
            $t === 'intento fallido' => self::IntentoFallido,
            $t === 'entregado' => self::Entregado,
            $t === 'cancelado' => self::Cancelado,
            default => throw new \UnexpectedValueException("Estado desconocido en el sistema anterior: {$texto}"),
        };
    }
}
