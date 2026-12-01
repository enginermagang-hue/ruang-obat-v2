<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class StockLedger extends Model
{
    protected $table = 'stock_ledger';

    /**
     * Mass assignment: hanya id yang dijaga; validasi tetap di FormRequest.
     *
     * @var array<int, string>
     */
    protected $guarded = ['id'];

    /**
     * Pagar aplikasi append-only (pelengkap trigger MySQL): model menolak
     * update/delete walau driver SQLite tidak punya trigger.
     */
    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException(__('stock.ledger.immutable_update'));
        });

        static::deleting(function (): void {
            throw new RuntimeException(__('stock.ledger.immutable_delete'));
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expired_date' => 'date',
            'qty_in_base' => 'decimal:4',
            'qty_out_base' => 'decimal:4',
            'balance_after_base' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    public $timestamps = false;

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    /**
     * @return BelongsTo<StockLot, $this>
     */
    public function stockLot(): BelongsTo
    {
        return $this->belongsTo(StockLot::class, 'stock_lot_id');
    }

    /**
     * @return BelongsTo<Drug, $this>
     */
    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_id');
    }

    /**
     * @return BelongsTo<FundSource, $this>
     */
    public function fundSource(): BelongsTo
    {
        return $this->belongsTo(FundSource::class, 'fund_source_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
