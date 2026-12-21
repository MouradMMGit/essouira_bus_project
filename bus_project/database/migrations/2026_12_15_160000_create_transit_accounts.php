<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transit_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('uid', 20)->unique();
            $table->unsignedInteger('bank');
            $table->unsignedInteger('balance')->default(0);
            $table->dateTime('expires_at')->nullable();
            $table->boolean('renew')->default(false);
            $table->dateTime('last_tap')->nullable();
            $table->timestamps();
        });

        Schema::create('transit_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('transit_accounts')->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->string('kind');
            $table->integer('bank_delta');
            $table->integer('card_delta');
            $table->unsignedInteger('bank_after');
            $table->unsignedInteger('card_after');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transit_entries');
        Schema::dropIfExists('transit_accounts');
    }
};
