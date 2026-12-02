<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\LplpoRequest;
use App\Models\LplpoLine;
use App\Models\LplpoReport;
use App\Notifications\NotificationDispatcher;
use App\Services\Planning\LplpoGenerator;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LplpoController extends ApiController
{
    public function __construct(private readonly LplpoGenerator $generator) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', LplpoReport::class);

        $query = FacilityQuery::apply(
            LplpoReport::query()
                ->with(['facility', 'generator:id,name', 'approver:id,name'])
                ->withCount('lines'),
            $request->user(),
        )
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('period_type'), fn ($q) => $q->where('period_type', $request->string('period_type')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->whereHas('facility', fn ($facility) => $facility->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term));
            });

        $this->applySort($query, $request, ['id', 'period_month', 'status'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(LplpoRequest $request): JsonResponse
    {
        $this->authorize('create', LplpoReport::class);

        $data = $request->validated();

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang membuat LPLPO fasilitas ini.'
        );

        $report = $this->generator->generate($request->user(), $data);

        AuditLogger::write('LPLPO', 'lplpo.generated', $report, null, $report->toArray());

        return $this->created($report->load(['lines.drug', 'subUnits'])->toArray());
    }

    public function show(LplpoReport $lplpoReport): JsonResponse
    {
        $this->authorize('view', $lplpoReport);

        return $this->ok($lplpoReport->load([
            'lines.drug', 'subUnits.subUnitFacility', 'facility', 'generator:id,name', 'approver:id,name',
        ])->toArray());
    }

    public function submit(LplpoReport $lplpoReport): JsonResponse
    {
        $this->authorize('update', $lplpoReport);

        if ($lplpoReport->status !== 'draft') {
            return response()->json(['message' => 'Hanya LPLPO draft yang bisa diajukan.'], 422);
        }

        $lplpoReport->forceFill(['status' => 'submitted', 'submitted_at' => now()])->save();

        AuditLogger::write('LPLPO', 'lplpo.submitted', $lplpoReport, null, ['status' => 'submitted']);

        app(NotificationDispatcher::class)->notifyApprovers(
            $lplpoReport,
            'lplpo.approve',
            (int) $lplpoReport->facility_id,
            'notifications.approval.lplpo_submitted',
            'notifications.approval.lplpo_submitted_body',
            ['ref' => '#'.$lplpoReport->getKey()],
            route('planning.lplpo.show', $lplpoReport),
            $lplpoReport->getAttribute('created_by'),
        );

        return $this->ok($lplpoReport->fresh()->toArray());
    }

    public function approve(LplpoReport $lplpoReport, Request $request): JsonResponse
    {
        $this->authorize('approve', $lplpoReport);

        if ($lplpoReport->status !== 'submitted') {
            return response()->json(['message' => 'Hanya LPLPO submitted yang bisa disetujui.'], 422);
        }

        $granted = (array) $request->input('lines', []);

        foreach ($granted as $line) {
            if (! is_array($line) || ! isset($line['lplpo_line_id'], $line['granted_base'])) {
                continue;
            }

            LplpoLine::query()
                ->where('lplpo_report_id', $lplpoReport->getKey())
                ->whereKey((int) $line['lplpo_line_id'])
                ->update(['granted_base' => (float) $line['granted_base'], 'updated_at' => now()]);
        }

        $lplpoReport->forceFill([
            'status' => 'approved',
            'approved_by' => $request->user()->getKey(),
        ])->save();

        AuditLogger::write('LPLPO', 'lplpo.approved', $lplpoReport, null, ['status' => 'approved']);

        $creatorId = $lplpoReport->getAttribute('created_by');

        if ($creatorId) {
            app(NotificationDispatcher::class)->notifyUser(
                (int) $creatorId,
                'notifications.approval.lplpo_approved',
                'notifications.approval.lplpo_approved_body',
                ['ref' => '#'.$lplpoReport->getKey()],
                route('planning.lplpo.show', $lplpoReport),
                'success',
                'approval',
                $lplpoReport,
            );
        }

        return $this->ok($lplpoReport->fresh()->load('lines')->toArray());
    }
}
