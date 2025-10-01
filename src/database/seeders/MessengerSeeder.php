<?php

namespace Dcs\Messenger\Database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MessengerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // تشغيل المايغريشن للباكج
        Artisan::call('migrate', [
            '--path' => 'vendor/dcs/messenger/src/database/migrations',
            '--force' => true,
        ]);

        // إضافة البيانات الافتراضية إلى جدول msg_files_types
        $now = Carbon::now();

        $filesTypes = [
            [
                'id' => 1,
                'Libelle' => 'image',
                'mimes' => 'image/jpeg,image/png,image/gif,image/webp,image/jpg',
                'max_size' => 5120,
                'icon' => 'la la-image',
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 2,
                'Libelle' => 'document',
                'mimes' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/pdf,text/plain',
                'max_size' => 10240,
                'icon' => 'la la-file',
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 3,
                'Libelle' => 'audio',
                'mimes' => 'audio/mpeg,audio/wav,audio/ogg,audio/x-m4a,audio/webm,audio/weba,video/webm',
                'max_size' => 5120,
                'icon' => 'la la-microphone',
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($filesTypes as $type) {
            DB::table('msg_files_types')->updateOrInsert(
                ['id' => $type['id']],
                $type
            );
        }

        $this->command->info('Default msg_files_types inserted successfully.');
    }
}
