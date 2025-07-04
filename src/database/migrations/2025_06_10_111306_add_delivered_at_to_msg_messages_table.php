<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('msg_messages', function (Blueprint $table) {
            $table->timestamp('delivered_at')->nullable()->after('seen');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('msg_messages', function (Blueprint $table) {
            $table->dropColumn('delivered_at');
        });
    }
};
