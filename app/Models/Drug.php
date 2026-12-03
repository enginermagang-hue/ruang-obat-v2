<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Drug extends Model
{
    use SoftDeletes;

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
            'is_lasa' => 'boolean',
            'is_high_alert' => 'boolean',
            'is_narcotic' => 'boolean',
            'is_vaccine' => 'boolean',
            'is_active' => 'boolean',
            'near_ed_months' => 'integer',
        ];
    }

    /**
     * Nilai kategori obat unik yang terisi, terurut alfabetis.
     *
     * @param  Builder<Drug>  $query
     */
    public function scopeCategories(Builder $query): void
    {
        $query->whereNotNull('category')
            ->where('category', '<>', '')
            ->distinct()
            ->orderBy('category');
    }

    /**
     * @return HasMany<DrugPackaging, $this>
     */
    public function packagings(): HasMany
    {
        return $this->hasMany(DrugPackaging::class, 'drug_id');
    }

    /**
     * @return HasMany<FacilityDrugSetting, $this>
     */
    public function facilitySettings(): HasMany
    {
        return $this->hasMany(FacilityDrugSetting::class, 'drug_id');
    }

    /**
     * @return HasMany<DrugPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(DrugPrice::class, 'drug_id');
    }

    /**
     * @return HasMany<StockLot, $this>
     */
    public function stockLots(): HasMany
    {
        return $this->hasMany(StockLot::class, 'drug_id');
    }

    /**
     * @return HasMany<StockLedger, $this>
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(StockLedger::class, 'drug_id');
    }

    /**
     * @return HasMany<PurchaseOrderItem, $this>
     */
    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'drug_id');
    }

    /**
     * @return HasMany<ReceiptItem, $this>
     */
    public function receiptItems(): HasMany
    {
        return $this->hasMany(ReceiptItem::class, 'drug_id');
    }

    /**
     * @return HasMany<Usage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(Usage::class, 'drug_id');
    }

    /**
     * @return HasMany<LplpoLine, $this>
     */
    public function lplpoLines(): HasMany
    {
        return $this->hasMany(LplpoLine::class, 'drug_id');
    }

    /**
     * @return HasMany<RkoLine, $this>
     */
    public function rkoLines(): HasMany
    {
        return $this->hasMany(RkoLine::class, 'drug_id');
    }

    /**
     * @return HasMany<ForecastDataset, $this>
     */
    public function forecastDatasets(): HasMany
    {
        return $this->hasMany(ForecastDataset::class, 'drug_id');
    }

    /**
     * @return HasMany<ForecastModel, $this>
     */
    public function forecastModels(): HasMany
    {
        return $this->hasMany(ForecastModel::class, 'drug_id');
    }
}
