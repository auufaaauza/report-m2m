<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'monthly_report_id',
    'customer_id',
    'uploaded_by',
    'original_filename',
    'stored_path',
    'file_hash',
    'file_size',
    'pdf_pages',
    'extracted_count',
    'valid_count',
    'needs_validation_count',
    'duplicate_count',
    'status',
    'preview_payload',
    'error_message',
    'committed_at',
])]
class ImportHistory extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'pdf_pages' => 'integer',
            'extracted_count' => 'integer',
            'valid_count' => 'integer',
            'needs_validation_count' => 'integer',
            'duplicate_count' => 'integer',
            'preview_payload' => 'array',
            'committed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MonthlyReport, $this>
     */
    public function monthlyReport(): BelongsTo
    {
        return $this->belongsTo(MonthlyReport::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}

