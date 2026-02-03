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
        Schema::create('envbridge_tokens', function (Blueprint $table) {
            $table->id();
            $table->text('token');
            $table->text('sync_key')->nullable();
            $table->json('user')->nullable();
            $table->json('current_project')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('envbridge_tokens');
    }
};
