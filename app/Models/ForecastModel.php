<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForecastModel extends Model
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
            'learning_rate' => 'decimal:4',
            'max_epochs' => 'integer',
            'target_error' => 'decimal:6',
            'split_ratio' => 'decimal:2',
            'random_seed' => 'integer',
            'mape' => 'decimal:2',
            'smape' => 'decimal:2',
            'mse' => 'decimal:6',
            'rmse' => 'decimal:6',
            'model_version' => 'integer',
            'trained_at' => 'datetime',
        ];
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

    /**
     * @return BelongsTo<ForecastDataset, $this>
     */
    public function dataset(): BelongsTo
    {
        return $this->belongsTo(ForecastDataset::class, 'dataset_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trained_by');
    }

    /**
     * @return HasMany<ForecastTrainLog, $this>
     */
    public function trainLogs(): HasMany
    {
        return $this->hasMany(ForecastTrainLog::class, 'forecast_model_id');
    }

    /**
     * @return HasMany<ForecastRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(ForecastRun::class, 'forecast_model_id');
    }
}
