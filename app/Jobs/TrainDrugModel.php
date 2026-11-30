<?php

namespace App\Jobs;

use App\Models\ForecastModel;
use App\Models\User;
use App\Services\Forecast\ForecastTrainer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Training ANN per obat dijalankan di queue (malam hari), bukan on-request.
 */
final class TrainDrugModel implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 600;

    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        public readonly int $modelId,
        public readonly ?int $actorId = null,
        public readonly array $params = [],
    ) {}

    public function handle(ForecastTrainer $trainer): void
    {
        /** @var ForecastModel $model */
        $model = ForecastModel::query()->findOrFail($this->modelId);
        $actor = $this->actorId === null ? null : User::query()->find($this->actorId);

        $trainer->train($model, $actor, $this->params);
    }
}
