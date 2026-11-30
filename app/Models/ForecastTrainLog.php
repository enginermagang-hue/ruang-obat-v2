<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForecastTrainLog extends Model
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
            'epoch' => 'integer',
            'mse' => 'decimal:6',
            'learning_rate' => 'decimal:4',
            'logged_at' => 'datetime',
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
}
