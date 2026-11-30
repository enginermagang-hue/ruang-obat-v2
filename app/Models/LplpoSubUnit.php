<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LplpoSubUnit extends Model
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
            'snapshot_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<LplpoReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(LplpoReport::class, 'lplpo_report_id');
    }

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function subUnitFacility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'sub_unit_facility_id');
    }
}
