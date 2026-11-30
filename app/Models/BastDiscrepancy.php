<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BastDiscrepancy extends Model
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
            'qty_short_base' => 'decimal:4',
        ];
    }

    /**
     * @return BelongsTo<Bast, $this>
     */
    public function bast(): BelongsTo
    {
        return $this->belongsTo(Bast::class, 'bast_id');
    }

    /**
     * @return BelongsTo<DistributionItem, $this>
     */
    public function distributionItem(): BelongsTo
    {
        return $this->belongsTo(DistributionItem::class, 'distribution_item_id');
    }
}
