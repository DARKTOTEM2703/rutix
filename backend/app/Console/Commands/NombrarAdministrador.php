<?php

namespace App\Console\Commands;

use App\Services\ContextoEmpresa;
use App\Services\UsuarioService;
use Illuminate\Console\Command;

class NombrarAdministrador extends Command
{
    protected $signature = 'usuario:administrador {correo : Cuenta ya registrada} {--empresa= : Identificador de la empresa}';

    protected $description = 'Da el rol de administrador a una cuenta que ya se registró';

    public function handle(UsuarioService $usuarios, ContextoEmpresa $contexto): int
    {
        if ($slug = $this->option('empresa')) {
            $empresa = $contexto->buscar((string) $slug);
            if (! $empresa) {
                $this->error("No existe la empresa «{$slug}».");

                return self::FAILURE;
            }
            $contexto->entrar($empresa);
        }

        try {
            $hecho = $usuarios->nombrarAdministrador((string) $this->argument('correo'));
        } finally {
            $contexto->salir();
        }

        if (! $hecho) {
            $this->error('No hay una cuenta con ese correo. Regístrala primero en la página.');

            return self::FAILURE;
        }
        $this->info('Listo: la cuenta ahora es administradora.');

        return self::SUCCESS;
    }
}
