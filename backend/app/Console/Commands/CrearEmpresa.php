<?php

namespace App\Console\Commands;

use App\Services\EmpresaService;
use App\Services\ReglaDeNegocio;
use Illuminate\Console\Command;

class CrearEmpresa extends Command
{
    protected $signature = 'empresa:crear {slug : Identificador corto, por ejemplo acme} {nombre : Nombre visible}';

    protected $description = 'Da de alta una empresa con su esquema y su usuario de base de datos';

    public function handle(EmpresaService $empresas): int
    {
        try {
            $empresa = $empresas->crear((string) $this->argument('slug'), (string) $this->argument('nombre'));
        } catch (ReglaDeNegocio $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Empresa «{$empresa->nombre}» creada en el esquema {$empresa->esquema}.");

        return self::SUCCESS;
    }
}
