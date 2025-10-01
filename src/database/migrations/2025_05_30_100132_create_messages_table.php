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
        Schema::create('msg_conversations', function (Blueprint $table) {
            $table->id();
            $table->integer('sender_id');
            $table->string('sender_type');//make null
            $table->integer('receiver_id');
            $table->string('receiver_type');//make null
            
            $table->integer('sender_sys_user_id');
            $table->integer('receiver_sys_user_id');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('msg_messages', function (Blueprint $table) {
            $table->id();
            $table->string('message')->nullable();
            $table->integer('from')->commment('sys_user_id');
            $table->integer('to')->commment('sys_user_id');
            $table->integer('msg_conversation_id');
            $table->boolean('seen')->default(false)->comment('Seen by receiver');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('msg_messages_files', function (Blueprint $table) {
            $table->id();
            $table->integer('msg_message_id');
            $table->string('file_name');
            $table->string('file_location');
            $table->integer('file_size');
            $table->string('file_extension');
            $table->integer('msg_files_type_id');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('msg_files_types', function (Blueprint $table) {
            $table->id();
            $table->string('Libelle');
            $table->string('mimes');
            $table->string('max_size');
            $table->string('icon');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('msg_conversations');
        Schema::dropIfExists('msg_messages');
        Schema::dropIfExists('msg_messages_files');
        Schema::dropIfExists('msg_files_types');

    }
};
