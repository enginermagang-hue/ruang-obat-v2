<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForecastDataset extends Model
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
            'window_start' => 'date',
            'window_end' => 'date',
            'series_json' => 'array',
            'min_value' => 'decimal:4',
            'max_value' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    public $timestamps = false;

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    /**
     * @return BelongsTo<Drug, $this>
     */
    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_id');
    }

    /**
     * @return HasMany<ForecastModel, $this>
     */
    public function models(): HasMany
    {
        return $this->hasMany(ForecastModel::class, 'dataset_id');
    }
}
