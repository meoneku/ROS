<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchMenuItem extends Model
{
    protected $fillable = [
        'branch_id',
        'menu_item_id',
        'is_available',
        'price_override',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'price_override' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
