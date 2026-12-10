<?php

namespace App\Models;

use App\Concerns\ClearsPublicCache;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Discount extends Model
{
    use ClearsPublicCache;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => DiscountType::class,
            'value' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function menuItems(): MorphToMany
    {
        return $this->morphedByMany(MenuItem::class, 'discountable');
    }

    public function categories(): MorphToMany
    {
        return $this->morphedByMany(Category::class, 'discountable');
    }

    public function status(?CarbonInterface $at = null): DiscountStatus
    {
        $at ??= now();

        if (! $this->is_active) {
            return DiscountStatus::Inactive;
        }

        if ($this->ends_at !== null && $this->ends_at->lessThanOrEqualTo($at)) {
            return DiscountStatus::Expired;
        }

        return $this->starts_at->greaterThan($at) ? DiscountStatus::Scheduled : DiscountStatus::Active;
    }

    public function scopeActiveAt(Builder $query, CarbonInterface $at): Builder
    {
        return $query->where('is_active', true)->where('starts_at', '<=', $at)
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $at));
    }
}
