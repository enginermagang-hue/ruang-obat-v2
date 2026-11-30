<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LplpoLine extends Model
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
            'stock_start_base' => 'decimal:4',
            'received_base' => 'decimal:4',
            'provision_base' => 'decimal:4',
            'usage_base' => 'decimal:4',
            'stock_end_base' => 'decimal:4',
            'stock_optimum_base' => 'decimal:4',
            'requested_base' => 'decimal:4',
            'granted_base' => 'decimal:4',
            'per_fund_json' => 'array',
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
     * @return BelongsTo<Drug, $this>
     */
    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_id');
    }
}
