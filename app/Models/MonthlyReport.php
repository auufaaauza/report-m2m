<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'customer_id',
    'period_month',
    'period_year',
    'period_label',
    'period_from',
    'period_thru',
    'pdf_total_tickets',
    'pdf_total_duration_minutes',
    'pdf_performance_percent',
    'sla_goal_percent',
    'status',
    'created_by',
])]
class MonthlyReport extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'integer',
            'period_year' => 'integer',
            'period_from' => 'date',
            'period_thru' => 'date',
            'pdf_total_tickets' => 'integer',
            'pdf_total_duration_minutes' => 'integer',
            'pdf_performance_percent' => 'float',
            'sla_goal_percent' => 'float',
        ];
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * @return HasMany<ImportHistory, $this>
     */
    public function importHistories(): HasMany
    {
        return $this->hasMany(ImportHistory::class);
    }
}

