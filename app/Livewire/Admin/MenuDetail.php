<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ManagesMenuItems;
use App\Models\Discount;
use App\Models\MenuItem;
use App\Services\MenuPricingService;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Halaman Detail Menu: semua data satu menu + aksi cepat. */
class MenuDetail extends Component
{
    use ManagesMenuItems;

    #[Locked]
    public int $menuItemId;

    public function mount(int $menuItemId): void
    {
        $this->menuItemId = MenuItem::query()->findOrFail($menuItemId)->id;
    }

    protected function afterArchive(): void
    {
        $this->redirectRoute('admin.menu', navigate: false);
    }

    public function render(MenuPricingService $pricing): View
    {
        $menu = MenuItem::query()
            ->with(['category' => fn ($query) => $query->withTrashed(), 'optionGroups.options', 'discounts', 'category.discounts'])
            ->findOrFail($this->menuItemId);
        $price = $pricing->calculate($menu);

        return view('livewire.admin.menu-detail', [
            'menu' => $menu,
            'price' => $price,
            'discount' => $price['discount_id'] ? Discount::query()->find($price['discount_id']) : null,
            'featuredCount' => MenuItem::query()->where('is_featured', true)->count(),
            'maxFeatured' => MenuItem::MAX_FEATURED,
            'orderCount' => $menu->orderItems()->count(),
        ]);
    }
}
