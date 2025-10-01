<?php

namespace Dcs\Messenger\Console;


use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

use Dcs\Messenger\MessengerServiceProvider;
use Dcs\Messenger\Database\seeders\MessengerSeeder;

class MessengerCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'messenger {action}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command to manage Messenger package installation and updates';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        switch ($this->argument('action')) {

            case 'install':
                // Publish vendor assets
                $this->call(
                    'vendor:publish',
                    [
                        '--provider' => MessengerServiceProvider::class,
                    ]
                );

                // Run migrations
                $this->call("migrate", [
                    '--path' => 'vendor/dcs/messenger/src/database/migrations'
                ]);

                // Run seeder
                $this->call(
                    'db:seed',
                    ['--class' => MessengerSeeder::class]
                );



                $this->info('Messenger package installed successfully.');



                break;

            case 'update':
                // Publish vendor assets with force
                $this->call(
                    'vendor:publish',
                    [
                        '--force' => true,
                        '--provider' => MessengerServiceProvider::class,
                    ]
                );

                // Run migrations
                $this->call("migrate", [
                    '--path' => File::isDirectory("packages/messenger") ?
                        'packages/messenger/src/database/migrations' :
                        'vendor/dcs/messenger/src/database/migrations'
                ]);

                // Run seeder
                $this->call(
                    'db:seed',
                    ['--class' => MessengerSeeder::class]
                );

                $this->info('Messenger package updated successfully.');
                break;

            case 'help':
                $this->info("messenger install -> override and publish, migrate, seed, update composer.json autoload-dev, add providers to config/app.php, create default theme, update web routes, and update admin layout with CSS/JS links and PDF upload modal\n");
                $this->info("messenger update -> override and publish all assets except config file, migrate, and seed\n");
                break;

            default:
                $this->error("===== NO COMMAND FOUND =====");
        }

        $this->info(Artisan::output());
        return 0;
    }



}
