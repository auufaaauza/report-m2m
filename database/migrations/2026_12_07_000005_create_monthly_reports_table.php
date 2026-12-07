<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('period_year');
            $table->string('period_label', 60);
            $table->date('period_from');
            $table->date('period_thru');
            $table->unsignedInteger('pdf_total_tickets')->nullable();
            $table->unsignedInteger('pdf_total_duration_minutes')->nullable();
            $table->decimal('pdf_performance_percent', 6, 2)->nullable();
            $table->decimal('sla_goal_percent', 5, 2)->default(99.00);
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['customer_id', 'period_year', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_reports');
    }
};

