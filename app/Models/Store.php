<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_id', 'store_code', 'alias_codes', 'name', 'monthly_quota', 'notes', 'serial_number_modem', 'imei', 'mac_address', 'is_active'])]
class Store extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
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
     * @return HasMany<Ticket, $this>
     */
    public function primaryTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'primary_store_id');
    }

    /**
     * @return BelongsToMany<Ticket, $this>
     */
    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'store_ticket')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function getFullLabelAttribute(): string
    {
        return trim($this->store_code . ' ' . $this->name);
    }
}

