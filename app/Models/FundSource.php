<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundSource extends Model
{
    /**
     * Mass assignment: hanya id yang dijaga; validasi tetap di FormRequest.
     *
     * @var array<int, string>
     */
    protected $guarded = ['id'];

    /**
     * @return HasMany<Budget, $this>
     */
    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class, 'fund_source_id');
    }

    /**
     * @return HasMany<DrugPrice, $this>
     */
    public function drugPrices(): HasMany
    {
        return $this->hasMany(DrugPrice::class, 'fund_source_id');
    }

    /**
     * @return HasMany<StockLot, $this>
     */
    public function stockLots(): HasMany
    {
        return $this->hasMany(StockLot::class, 'fund_source_id');
    }
}
