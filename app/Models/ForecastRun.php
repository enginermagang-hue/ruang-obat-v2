<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForecastRun extends Model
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
            'period_month' => 'date',
            'predicted_base' => 'decimal:4',
            'actual_base' => 'decimal:4',
            'error_pct' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public $timestamps = false;

    /**
     * @return BelongsTo<ForecastModel, $this>
     */
    public function model(): BelongsTo
    {
        return $this->belongsTo(ForecastModel::class, 'forecast_model_id');
    }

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
}
