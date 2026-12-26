<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->uuid('client_id')->nullable();
            $table->char('client_payload_hash', 64)->nullable();

            $table->unique(['user_id', 'client_id']);
        });
    }
};
