<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockInTransit extends Model
{
    protected $table = 'stock_in_transit';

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
            'expired_date' => 'date',
            'qty_base' => 'decimal:4',
            'issued_at' => 'datetime',
            'received_at' => 'datetime',
            'days_in_transit' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Distribution, $this>
     */
    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class, 'distribution_id');
    }

    /**
     * @return BelongsTo<DistributionItem, $this>
     */
    public function distributionItem(): BelongsTo
    {
        return $this->belongsTo(DistributionItem::class, 'distribution_item_id');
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
     * @return BelongsTo<Drug, $this>
     */
    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_id');
    }

    /**
     * @return BelongsTo<FundSource, $this>
     */
    public function fundSource(): BelongsTo
    {
        return $this->belongsTo(FundSource::class, 'fund_source_id');
    }
}
