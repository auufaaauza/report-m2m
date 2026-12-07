<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('monthly_report_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_filename');
            $table->string('stored_path')->nullable();
            $table->string('file_hash', 64)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedSmallInteger('pdf_pages')->default(0);
            $table->unsignedInteger('extracted_count')->default(0);
            $table->unsignedInteger('valid_count')->default(0);
            $table->unsignedInteger('needs_validation_count')->default(0);
            $table->unsignedInteger('duplicate_count')->default(0);
            $table->string('status', 30)->default('preview');
            $table->longText('preview_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_histories');
    }
};

