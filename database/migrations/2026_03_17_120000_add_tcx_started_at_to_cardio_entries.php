<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cardio_entries', function (Blueprint $table): void {
            $table->dateTime('tcx_started_at')->nullable();
            $table->unique(['user_id', 'tcx_started_at']);
        });
    }
};
