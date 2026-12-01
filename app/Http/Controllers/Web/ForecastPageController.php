<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\ForecastModel;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman prediksi ANN: daftar model, form training, detail + prediksi.
 */
class ForecastPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ForecastModel::class);

        return view('pages.planning.forecast.index', [
            'canCreate' => $request->user()->can('create', ForecastModel::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', ForecastModel::class);

        $user = $request->user();
        $access = new FacilityAccess($user);

        /** @var Collection<int, Facility> $facilities */
        $facilities = Facility::query()
            ->whereIn('id', $access->visibleFacilityIds())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type'])
            ->filter(fn (Facility $facility): bool => $access->canWrite((int) $facility->getKey()))
            ->values();

        return view('pages.planning.forecast.form', [
            'facilities' => $facilities,
            'drugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->get(['id', 'generic_name', 'strength', 'dosage_form', 'ucum_unit']),
        ]);
    }

    public function show(Request $request, ForecastModel $forecast_model): View
    {
        $this->authorize('view', $forecast_model);

        $forecast_model->load([
            'drug',
            'facility',
            'dataset',
            'trainLogs' => fn ($query) => $query->orderBy('epoch'),
            'runs' => fn ($query) => $query->orderByDesc('period_month'),
            'trainer:id,name',
        ]);

        $user = $request->user();

        return view('pages.planning.forecast.show', [
            'model' => $forecast_model,
            'canPredict' => $forecast_model->status === 'ready'
                && $user->can('create', ForecastModel::class)
                && $user->can('update', $forecast_model),
            'canRetrain' => $user->can('create', ForecastModel::class)
                && $user->can('update', $forecast_model),
        ]);
    }
}
