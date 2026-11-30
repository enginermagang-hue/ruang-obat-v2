<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RkoLine extends Model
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
            'avg_usage_12m' => 'decimal:4',
            'buffer_pct' => 'decimal:2',
            'lead_time_months' => 'decimal:2',
            'stock_end_base' => 'decimal:4',
            'need_base' => 'decimal:4',
        ];
    }

    /**
     * @return BelongsTo<Rko, $this>
     */
    public function rko(): BelongsTo
    {
        return $this->belongsTo(Rko::class, 'rko_id');
    }

    /**
     * @return BelongsTo<Drug, $this>
     */
    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_id');
    }
}
