<?php

namespace App\Console\Commands;

use App\Jobs\TrainDrugModel;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\ForecastModel;
use App\Services\Forecast\ForecastDatasetBuilder;
use App\Services\Forecast\ForecastTrainer;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Latih model ANN secara manual.
 *
 * Default mensyaratkan pasangan fasilitas + obat. `--all` menyapu semua pasangan
 * yang punya ≥12 bulan pemakaian berisi dalam window 24 bulan terakhir.
 *
 * Tanpa `--sync`, model dibuat berstatus `training` lalu job `TrainDrugModel`
 * dikirim ke queue. Dengan `--sync`, training dijalankan langsung di proses CLI.
 */
class TrainForecastCommand extends Command
{
    protected $signature = 'forecast:train
        {--all : Latih semua pasangan fasilitas x obat yang memenuhi syarat}
        {--facility= : Kode fasilitas, mis. PKM-01}
        {--drug= : Kunci obat generic|strength|form (mis. "parasetamol|500|TABLET") atau id}
        {--sync : Jalankan training langsung tanpa queue}
        {--force : Latih ulang walau sudah ada model siap hari ini}
        {--epochs=1000 : Maksimum epoch}
        {--hidden=12 : Jumlah neuron hidden layer}
        {--lr=0.1 : Learning rate}
        {--seed=42 : Random seed (reproducible)}';

    protected $description = 'Latih model ANN perencanaan kebutuhan obat (manual)';

    public function handle(ForecastDatasetBuilder $builder, ForecastTrainer $trainer): int
    {
        $pairs = $this->resolvePairs();

        if ($pairs === null) {
            return self::FAILURE;
        }

        if ($pairs === []) {
            $this->components->warn('Tidak ada pasangan fasilitas x obat dengan histori ≥12 bulan berisi.');

            return self::SUCCESS;
        }

        $params = ['hidden_units' => (int) $this->option('hidden')];
        $sync = (bool) $this->option('sync');
        $force = (bool) $this->option('force');
        $all = (bool) $this->option('all');
        $failed = false;
        $rows = [];

        foreach ($pairs as $pair) {
            [$facility, $drug] = $pair;

            $row = $this->trainPair($builder, $trainer, $facility, $drug, $params, $sync, $force);

            if ($row['status'] === 'failed') {
                $failed = true;
            }

            $rows[] = $row;
        }

        $this->table(
            ['Fasilitas', 'Obat', 'Arsitektur', 'Status', 'MAPE', 'Catatan'],
            array_map(static fn (array $row): array => [
                $row['facility'],
                $row['drug'],
                $row['architecture'],
                $row['status'],
                $row['mape'],
                $row['note'],
            ], $rows)
        );

        if ($failed && ! $all) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{0: Facility, 1: Drug}>|null
     */
    private function resolvePairs(): ?array
    {
        if ($this->option('all')) {
            return $this->eligiblePairs();
        }

        $facilityCode = $this->option('facility');
        $drugKey = $this->option('drug');

        if ($facilityCode === null || $drugKey === null) {
            $this->components->error('Sebutkan --facility dan --drug, atau gunakan --all.');

            return null;
        }

        $facility = Facility::query()->where('code', (string) $facilityCode)->first();

        if ($facility === null) {
            $this->components->error('Fasilitas tidak ditemukan: '.$facilityCode);

            return null;
        }

        $drug = $this->findDrug((string) $drugKey);

        if ($drug === null) {
            $this->components->error('Obat tidak ditemukan: '.$drugKey.' (format: generic|strength|form)');

            return null;
        }

        return [[$facility, $drug]];
    }

    /**
     * @return array<int, array{0: Facility, 1: Drug}>
     */
    private function eligiblePairs(): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths(ForecastDatasetBuilder::HISTORY_MONTHS);
        $end = Carbon::now()->startOfMonth();

        $rows = DB::table('usages')
            ->select('facility_id', 'drug_id', 'used_at')
            ->whereNull('voided_at')
            ->whereIn('activity_type', ['prescription', 'procedure', 'outreach'])
            ->whereDate('used_at', '>=', $start->toDateString())
            ->whereDate('used_at', '<', $end->toDateString())
            ->get();

        $months = [];

        foreach ($rows as $row) {
            $key = $row->facility_id.':'.$row->drug_id;
            $months[$key][Carbon::parse($row->used_at)->format('Y-m')] = true;
        }

        $facilities = Facility::query()->get()->keyBy('id')->all();
        $drugs = Drug::query()->get()->keyBy('id')->all();

        $pairs = [];

        foreach ($months as $key => $periods) {
            if (count($periods) < ForecastDatasetBuilder::MIN_MONTHS) {
                continue;
            }

            [$facilityId, $drugId] = array_map('intval', explode(':', (string) $key));
            $facility = $facilities[$facilityId] ?? null;
            $drug = $drugs[$drugId] ?? null;

            if ($facility instanceof Facility && $drug instanceof Drug) {
                $pairs[] = [$facility, $drug];
            }
        }

        usort($pairs, static fn (array $a, array $b): int => [$a[0]->code, $a[1]->generic_name] <=> [$b[0]->code, $b[1]->generic_name]);

        return $pairs;
    }

    private function findDrug(string $key): ?Drug
    {
        if (ctype_digit($key)) {
            return Drug::query()->find((int) $key);
        }

        $parts = explode('|', $key);

        if (count($parts) !== 3) {
            return null;
        }

        [$generic, $strength, $form] = $parts;

        return Drug::query()
            ->where('generic_name', $generic)
            ->where('strength', $strength)
            ->where('dosage_form', $form)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{facility: string, drug: string, architecture: string, status: string, mape: string, note: string}
     */
    private function trainPair(
        ForecastDatasetBuilder $builder,
        ForecastTrainer $trainer,
        Facility $facility,
        Drug $drug,
        array $params,
        bool $sync,
        bool $force,
    ): array {
        $base = [
            'facility' => (string) $facility->code,
            'drug' => $drug->generic_name.' '.(string) $drug->strength.' '.(string) $drug->dosage_form,
            'architecture' => '12-'.(int) $params['hidden_units'].'-1',
            'status' => 'queued',
            'mape' => '-',
            'note' => $sync ? 'training langsung' : 'dikirim ke queue',
        ];

        if (! $force) {
            $trainedToday = ForecastModel::query()
                ->where('facility_id', $facility->getKey())
                ->where('drug_id', $drug->getKey())
                ->where('status', 'ready')
                ->where('trained_at', '>=', Carbon::today())
                ->exists();

            if ($trainedToday) {
                return ['status' => 'skipped', 'note' => 'sudah dilatih hari ini (pakai --force untuk ulang)'] + $base;
            }
        }

        try {
            $bundle = $builder->build((int) $facility->getKey(), (int) $drug->getKey());

            $model = ForecastModel::query()->create([
                'facility_id' => $facility->getKey(),
                'drug_id' => $drug->getKey(),
                'dataset_id' => $bundle['dataset']->getKey(),
                'architecture' => '12-'.(int) $params['hidden_units'].'-1',
                'activation' => 'sigmoid',
                'learning_rate' => (float) $this->option('lr'),
                'max_epochs' => (int) $this->option('epochs'),
                'target_error' => null,
                'split_ratio' => 0.7,
                'random_seed' => (int) $this->option('seed'),
                'weights_json' => '{}',
                'status' => 'training',
                'model_version' => $this->nextVersion((int) $facility->getKey(), (int) $drug->getKey()),
            ]);

            if ($sync) {
                $model = $trainer->train($model, null, $params);

                return [
                    'status' => (string) $model->status,
                    'mape' => $model->mape === null ? '-' : number_format((float) $model->mape, 2, ',', '.').'%',
                    'note' => 'epoch '.(int) $model->max_epochs,
                ] + $base;
            }

            TrainDrugModel::dispatch((int) $model->getKey(), null, $params);

            return $base;
        } catch (Throwable $exception) {
            return [
                'status' => 'failed',
                'note' => mb_substr($exception->getMessage(), 0, 120),
            ] + $base;
        }
    }

    private function nextVersion(int $facilityId, int $drugId): int
    {
        $max = (int) ForecastModel::query()
            ->where('facility_id', $facilityId)
            ->where('drug_id', $drugId)
            ->max('model_version');

        return $max + 1;
    }
}
