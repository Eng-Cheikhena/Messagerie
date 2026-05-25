<?php

namespace Dcs\Messenger\Database\seeders;


use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class MessengerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Run the migrations for the Messenger package
        Artisan::call('migrate', [
            '--path' => 'vendor/dcs/messenger/src/database/migrations',
            '--force' => true, // Force the migration to run in production
        ]);

        // Optionally, you can call other seeders here if needed
        // $this->call(OtherSeeder::class);
    }
}

