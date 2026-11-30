<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrugPackaging extends Model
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
            'qty_in_base' => 'decimal:4',
            'is_default_purchase' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Drug, $this>
     */
    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_id');
    }

    /**
     * @return BelongsTo<DrugPackaging, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(DrugPackaging::class, 'parent_id');
    }

    /**
     * @return HasMany<DrugPackaging, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(DrugPackaging::class, 'parent_id');
    }
}
