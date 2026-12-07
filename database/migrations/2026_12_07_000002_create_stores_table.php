<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('store_code', 40);
            $table->string('alias_codes', 120)->nullable();
            $table->string('name');
            $table->string('monthly_quota', 40)->nullable();
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['customer_id', 'store_code']);
            $table->index('store_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};

