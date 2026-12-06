<?php

namespace App\Models;

use App\Concerns\ClearsPublicCache;
use App\Enums\BannerLinkType;
use App\Enums\DiscountStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banner extends Model
{
    use ClearsPublicCache;

    public const int MAX_ACTIVE = 5;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'link_type' => BannerLinkType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function menuTarget(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'target_id');
    }

    public function categoryTarget(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'target_id');
    }

    public function promoCodeTarget(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'target_id');
    }

    public function status(?CarbonInterface $at = null): DiscountStatus
    {
        $at ??= now();
        if (! $this->is_active) {
            return DiscountStatus::Inactive;
        }
        if ($this->ends_at?->lessThanOrEqualTo($at)) {
            return DiscountStatus::Expired;
        }

        return $this->starts_at?->greaterThan($at) ? DiscountStatus::Scheduled : DiscountStatus::Active;
    }

    public function scopeActiveAt(Builder $query, CarbonInterface $at): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $at))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at));
    }

    /** Data siap dipakai carousel WEB3; menu tersembunyi / kode berakhir tidak ikut (BR-45). */
    public function scopeDisplayableAt(Builder $query, CarbonInterface $at): Builder
    {
        return $query->activeAt($at)->where('image_path', '!=', '')
            ->where(function (Builder $query) use ($at): void {
                $query->whereIn('link_type', [BannerLinkType::None->value, BannerLinkType::PromoPage->value])
                    ->orWhere(fn (Builder $q) => $q->where('link_type', BannerLinkType::Menu->value)
                        ->whereHas('menuTarget', fn (Builder $menu) => $menu->visible()->whereHas('category')))
                    ->orWhere(fn (Builder $q) => $q->where('link_type', BannerLinkType::Category->value)
                        ->whereHas('categoryTarget', fn (Builder $category) => $category->withVisibleMenus()))
                    ->orWhere(fn (Builder $q) => $q->where('link_type', BannerLinkType::PromoCode->value)
                        ->whereHas('promoCodeTarget', fn (Builder $promo) => $promo->activeAt($at)));
            });
    }

    public function targetLabel(): string
    {
        return match ($this->link_type) {
            BannerLinkType::None => 'Tanpa tautan',
            BannerLinkType::PromoPage => 'Halaman Promo',
            BannerLinkType::Menu => $this->menuTarget?->name ?? 'Menu tidak tersedia',
            BannerLinkType::Category => $this->categoryTarget?->name ?? 'Kategori tidak tersedia',
            BannerLinkType::PromoCode => $this->promoCodeTarget?->code ?? 'Kode promo tidak tersedia',
        };
    }
}
