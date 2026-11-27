<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogoSeeder::class);
        $this->call(PersonaSeeder::class);
        $this->call(ProyectoSeeder::class);
        $this->call(UsuarioSeeder::class);
    }
}