<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Distribution extends Model
{
    /**
     * Mass assignment: hanya id yang dijaga; validasi tetap di FormRequest.
     *
     * @var array<int, string>
     */
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'total_value' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function fromFacility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'from_facility_id');
    }

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function toFacility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'to_facility_id');
    }

    /**
     * @return BelongsTo<StockRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(StockRequest::class, 'request_id');
    }

    /**
     * @return BelongsTo<FundSource, $this>
     */
    public function fundSource(): BelongsTo
    {
        return $this->belongsTo(FundSource::class, 'fund_source_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * @return HasMany<DistributionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(DistributionItem::class, 'distribution_id');
    }

    /**
     * @return BelongsTo<Bast, $this>
     */
    public function bast(): BelongsTo
    {
        return $this->belongsTo(Bast::class, 'distribution_id');
    }

    /**
     * @return BelongsTo<StockInTransit, $this>
     */
    public function inTransit(): BelongsTo
    {
        return $this->belongsTo(StockInTransit::class, 'distribution_id');
    }
}
