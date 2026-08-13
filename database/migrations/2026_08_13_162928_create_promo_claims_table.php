<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('promocode_id')->constrained()->onDelete('cascade');
            $table->decimal('bonus_amount', 12, 2);
            $table->enum('status', ['claimed', 'revoked'])->default('claimed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_claims');
    }
};