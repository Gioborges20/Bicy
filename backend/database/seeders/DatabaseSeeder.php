<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Carga padrão do banco (`php artisan db:seed` ou `migrate --seed`): os JSONs de database/data/.
     * Pode ser executada mais de uma vez sem duplicar registros nem desfazer alterações.
     */
    public function run(): void
    {
        $this->call(PlanningDemoSeeder::class);
    }
}
