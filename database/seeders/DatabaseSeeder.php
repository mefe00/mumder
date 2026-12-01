<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Seeders are listed explicitly; the orchestrator adds them at wave ends.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            BoardsSeeder::class,
            SiteStructureSeeder::class,
            HomepageContentSeeder::class,
        ]);
    }
}
