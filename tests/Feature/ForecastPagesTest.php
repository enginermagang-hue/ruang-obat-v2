<?php

use App\Models\Drug;
use App\Models\Facility;
use App\Models\ForecastDataset;
use App\Models\ForecastModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function forecastPageUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function forecastPageFacility(string $code): int
{
    return (int) Facility::query()->where('code', $code)->value('id');
}

function forecastPageModel(string $status = 'ready', string $facilityCode = 'PKM-01'): ForecastModel
{
    $facilityId = forecastPageFacility($facilityCode);
    $drugId = (int) Drug::query()->firstOrFail()->id;

    $dataset = ForecastDataset::query()->create([
        'facility_id' => $facilityId,
        'drug_id' => $drugId,
        'window_start' => now()->subMonths(11)->startOfMonth()->toDateString(),
        'window_end' => now()->startOfMonth()->toDateString(),
        'series_json' => array_fill(0, 12, 10),
        'min_value' => 10,
        'max_value' => 10,
        'source' => 'USAGE',
        'data_hash' => str_repeat('a', 64),
    ]);

    return ForecastModel::query()->create([
        'facility_id' => $facilityId,
        'drug_id' => $drugId,
        'dataset_id' => $dataset->id,
        'architecture' => '12-12-1',
        'activation' => 'sigmoid',
        'learning_rate' => 0.1,
        'max_epochs' => 100,
        'split_ratio' => 0.7,
        'weights_json' => '{}',
        'status' => $status,
        'mape' => 3.65,
        'smape' => 4.1,
        'rmse' => 0.5,
        'mse' => 0.25,
        'model_version' => 1,
        'trained_by' => forecastPageUser('apoteker.pkm@ruang-obat.test')->id,
        'trained_at' => now(),
    ]);
}

it('renders the forecast list for roles with read permission', function () {
    $this->actingAs(forecastPageUser('operator.pustu@ruang-obat.test'))
        ->get('/prediksi')
        ->assertOk()
        ->assertSee('Prediksi kebutuhan (ANN)')
        ->assertDontSee(route('planning.forecast.create'));

    $this->actingAs(forecastPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/prediksi')
        ->assertOk()
        ->assertSee('Latih model');

    $this->actingAs(forecastPageUser('pembuat.po@ruang-obat.test'))
        ->get('/prediksi')
        ->assertForbidden();
});

it('opens the training form only for roles with train permission', function () {
    $this->actingAs(forecastPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/prediksi/buat')
        ->assertOk()
        ->assertSee('Latih model prediksi')
        ->assertSee('Parameter lanjutan');

    $this->actingAs(forecastPageUser('operator.pustu@ruang-obat.test'))
        ->get('/prediksi/buat')
        ->assertForbidden();
});

it('shows metrics and actions for a ready model', function () {
    $model = forecastPageModel('ready');

    $this->actingAs(forecastPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/prediksi/'.$model->id)
        ->assertOk()
        ->assertSee('MAPE')
        ->assertSee('3,65%')
        ->assertSee('Prediksi bulan depan')
        ->assertSee('ask()', false);
});

it('shows the training note without predict for a training model', function () {
    $model = forecastPageModel('training');

    $this->actingAs(forecastPageUser('apoteker.pkm@ruang-obat.test'))
        ->get('/prediksi/'.$model->id)
        ->assertOk()
        ->assertSee('Model sedang dilatih')
        ->assertDontSee('x-on:click="predict()"', false);
});
