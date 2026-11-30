<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityScope;
use App\Http\Requests\QuarantineLotRequest;
use App\Models\QuarantineLot;
use App\Models\StockLot;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use App\Support\FacilityAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Karantina (FR-22b): lot ED lewat/rusak dipindah ke state QUARANTINE,
 * tidak tersedia untuk distribusi, diberi label unik. Tidak menghapus stok.
 */
class QuarantineLotController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', QuarantineLot::class);

        $query = QuarantineLot::query()->with(['stockLot.drug', 'facility'])
            ->when($request->filled('facility_id'), fn ($q) => $q->where('facility_id', (int) $request->query('facility_id')));

        $access = new FacilityAccess($request->user());

        if ($access->scope() !== FacilityScope::ALL) {
            $query->whereIn('facility_id', $access->visibleFacilityIds());
        }

        return $this->paginated($this->applySort($query, $request, ['id', 'quarantined_at'], 'id')->paginate($this->perPage($request)));
    }

    public function store(QuarantineLotRequest $request): JsonResponse
    {
        $this->authorize('create', QuarantineLot::class);

        $data = $request->validated();

        $quarantine = DB::transaction(function () use ($data, $request): QuarantineLot {
            /** @var StockLot $lot */
            $lot = StockLot::query()->whereKey($data['stock_lot_id'])->lockForUpdate()->firstOrFail();

            abort_unless(
                (new FacilityAccess($request->user()))->canWrite((int) $lot->facility_id),
                403,
                'Tidak berwenang mengarantina lot fasilitas ini.'
            );

            if ($lot->state !== 'AVAILABLE') {
                abort(422, 'Hanya lot AVAILABLE yang bisa dikarantina.');
            }

            if ((float) $lot->qty_on_hand_base <= 0) {
                abort(422, 'Lot tanpa saldo tidak perlu dikarantina.');
            }

            $lot->forceFill(['state' => 'QUARANTINE'])->save();

            return QuarantineLot::query()->create([
                'stock_lot_id' => $lot->getKey(),
                'facility_id' => $lot->facility_id,
                'reason' => $data['reason'],
                'quarantined_at' => now(),
                'label_code' => DocumentNumberGenerator::next((int) $lot->facility_id, 'QRN'),
            ]);
        });

        AuditLogger::write('DESTRUCTION', 'quarantine.created', $quarantine, null, $quarantine->toArray(), $quarantine->label_code);

        return $this->created($quarantine->load('stockLot.drug')->toArray());
    }
}
