<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'monthly_report_id',
    'customer_id',
    'import_history_id',
    'category_id',
    'primary_store_id',
    'sequence_no',
    'ticket_number',
    'started_at',
    'finished_at',
    'duration_minutes',
    'source_page',
    'raw_problem',
    'raw_reason',
    'raw_solution',
    'raw_text',
    'problem_summary',
    'solution_summary',
    'detected_store_code',
    'store_display_name',
    'has_no_store',
    'is_sla_eligible',
    'sla_classification_note',
    'validation_status',
    'validation_notes',
    'validated_by',
    'validated_at',
])]
class Ticket extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence_no' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_minutes' => 'integer',
            'source_page' => 'integer',
            'has_no_store' => 'boolean',
            'is_sla_eligible' => 'boolean',
            'validated_at' => 'datetime',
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
     * @return BelongsTo<ImportHistory, $this>
     */
    public function importHistory(): BelongsTo
    {
        return $this->belongsTo(ImportHistory::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function primaryStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'primary_store_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * @return BelongsToMany<Store, $this>
     */
    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class, 'store_ticket')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}

