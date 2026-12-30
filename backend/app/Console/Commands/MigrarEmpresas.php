<?php

namespace App\Console\Commands;

use App\Services\EmpresaService;
use Illuminate\Console\Command;

class MigrarEmpresas extends Command
{
    protected $signature = 'empresa:migrar';

    protected $description = 'Aplica las migraciones pendientes a todas las empresas';

    public function handle(EmpresaService $empresas): int
    {
        $this->info("Empresas al día: {$empresas->migrarTodas()}.");

        return self::SUCCESS;
    }
}
