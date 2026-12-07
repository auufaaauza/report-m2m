<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('monthly_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('import_history_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('primary_store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->unsignedInteger('sequence_no')->nullable();
            $table->string('ticket_number', 40);
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->unsignedSmallInteger('source_page')->default(1);
            $table->text('raw_problem')->nullable();
            $table->text('raw_reason')->nullable();
            $table->text('raw_solution')->nullable();
            $table->longText('raw_text')->nullable();
            $table->text('problem_summary')->nullable();
            $table->text('solution_summary')->nullable();
            $table->string('detected_store_code', 40)->nullable();
            $table->string('store_display_name')->nullable();
            $table->boolean('has_no_store')->default(false);
            $table->boolean('is_sla_eligible')->default(false);
            $table->string('sla_classification_note')->nullable();
            $table->string('validation_status', 30)->default('valid');
            $table->text('validation_notes')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['customer_id', 'monthly_report_id', 'ticket_number'], 'tickets_customer_report_number_unique');
            $table->index(['customer_id', 'started_at']);
            $table->index('category_id');
            $table->index('validation_status');
            $table->index('is_sla_eligible');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};

