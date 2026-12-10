<?php

namespace Tests\Feature;

use App\Enums\DiscountStatus;
use App\Livewire\Admin\PromoCodes;
use App\Models\Admin;
use App\Models\Order;
use App\Models\PromoCode;
use App\Services\PromoCodeService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPromoCodesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function form()
    {
        return Livewire::test(PromoCodes::class, ['showForm' => true])->set('form.code', ' hemat10 ')
            ->set('form.value', 10)->set('form.max_discount', 5000)->set('form.starts_at', '2026-12-02T10:00');
    }

    public function test_owner_creates_edits_views_toggles_and_deletes_a_code(): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        Order::factory()->create();
        $this->get(route('admin.promo'))->assertOk()->assertSee('Kode promo');
        $this->get(route('admin.promo-codes.index'))->assertOk()->assertSeeLivewire(PromoCodes::class);
        $this->get(route('admin.promo-codes.create'))->assertOk();
        $this->form()->call('save')->assertHasNoErrors()->assertRedirect(route('admin.promo-codes.index'));
        $promo = PromoCode::query()->sole();
        $this->assertSame('HEMAT10', $promo->code);
        $this->assertSame(1, $promo->per_customer_limit);
        $this->assertNull($promo->ends_at);
        $this->get(route('admin.promo-codes.edit', $promo))->assertOk();
        Livewire::test(PromoCodes::class, ['showForm' => true, 'promoId' => $promo->id])->set('form.type', 'fixed')
            ->set('form.value', 2500)->set('form.quota', 10)->call('save')->assertHasNoErrors();
        $this->assertNull($promo->refresh()->max_discount);
        $this->assertSame(2500, $promo->value);
        $list = Livewire::test(PromoCodes::class)->call('showDetail', $promo->id)->assertSee('HEMAT10')->assertSee('Batas per nomor WA')
            ->call('closeDetail')->assertSet('detailId', null)->call('toggleActive', $promo->id);
        $this->assertFalse($promo->refresh()->is_active);
        $list->call('confirmDelete', $promo->id)->call('cancelDelete');
        $this->assertModelExists($promo);
        $list->call('confirmDelete', $promo->id)->call('delete')->assertHasNoErrors();
        $this->assertModelMissing($promo);
    }

    public function test_only_owner_can_access_pages_and_livewire_actions(): void
    {
        $this->get(route('admin.promo-codes.index'))->assertRedirectToRoute('admin.login');
        Livewire::test(PromoCodes::class)->assertForbidden();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get(route('admin.promo-codes.index'))->assertForbidden();
        $this->get(route('admin.promo-codes.create'))->assertForbidden();
        Livewire::test(PromoCodes::class)->assertForbidden();
        $this->actingAs(Admin::factory()->owner()->create(['must_change_password' => true]), 'admin');
        Livewire::test(PromoCodes::class)->assertForbidden();
    }

    public function test_bulk_selection_switches_same_state_and_deletes_only_confirmed_codes(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $codes = collect(range(1, 21))->map(fn ($i) => PromoCode::query()->create(['code' => 'BULK'.$i,
            'type' => 'fixed', 'value' => 1000, 'starts_at' => now()->subDay(), 'is_active' => true]));
        $list = Livewire::test(PromoCodes::class)->call('selectPage')->assertCount('selected', 20)
            ->call('toggleActive', $codes->last()->id)->assertHasNoErrors();
        $this->assertSame(20, PromoCode::query()->where('is_active', false)->count());
        $this->assertTrue($codes->first()->refresh()->is_active);
        $list->call('nextPage')->assertSet('selected', [])->call('selectPage')->assertCount('selected', 1)
            ->set('search', 'BULK21')->assertSet('selected', [])->call('selectPage')->call('confirmDeleteSelected')
            ->assertSee('Hapus 1 kode promo terpilih?')->call('cancelDelete')->assertSet('deletingIds', []);
        $this->assertDatabaseCount('promo_codes', 21);
        $list->call('confirmDeleteSelected')->set('selected', [(string) $codes->first()->id])->call('delete')->assertHasNoErrors();
        $this->assertModelMissing($codes->last());
        $this->assertModelExists($codes->first());
    }

    public function test_bulk_delete_rejects_used_or_missing_codes_without_partial_deletion(): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $this->form()->call('save');
        $unused = PromoCode::query()->sole();
        $used = PromoCode::query()->create(['code' => 'USED10', 'type' => 'fixed', 'value' => 1000,
            'starts_at' => now()->subDay(), 'used_count' => 1]);
        $list = Livewire::test(PromoCodes::class)->set('selected', [(string) $unused->id, (string) $used->id])
            ->call('confirmDeleteSelected')->call('delete')->assertHasErrors('deletePromo');
        $this->assertDatabaseCount('promo_codes', 2);
        $list->call('cancelDelete')->set('selected', [(string) $unused->id, '999999'])->call('confirmDeleteSelected')->assertHasErrors('selected.1');
        $this->assertDatabaseCount('promo_codes', 2);
    }

    public function test_pagination_visits_each_record_once_and_page_sizes_clear_selection(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $codes = collect(range(1, 45))->map(fn ($i) => PromoCode::query()->create(['code' => 'PAGE'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'type' => 'fixed', 'value' => 1000, 'starts_at' => now()->subDay(), 'is_active' => true]));
        $list = Livewire::test(PromoCodes::class)->set('pageSize', '10')->call('applyPageSize');
        $seen = [];
        foreach (range(1, 5) as $page) {
            $list->assertViewHas('promos', function ($promos) use (&$seen, $page): bool {
                $seen = array_merge($seen, $promos->getCollection()->modelKeys());

                return $promos->currentPage() === $page && $promos->count() === ($page === 5 ? 5 : 10);
            });
            if ($page < 5) {
                $list->call('selectPage')->call('nextPage')->assertSet('selected', []);
            }
        }
        $this->assertSame($codes->reverse()->pluck('id')->all(), $seen);
        $list->call('previousPage')->assertViewHas('promos', fn ($p): bool => $p->currentPage() === 4)
            ->set('jumpPage', '1')->call('jumpToPage')->assertHasNoErrors();
        foreach (['20' => 20, '50' => 45, '100' => 45] as $size => $expectedCount) {
            $list->call('selectPage')->set('pageSize', (string) $size)->call('applyPageSize')
                ->assertHasNoErrors()->assertSet('selected', [])
                ->assertViewHas('promos', fn ($p): bool => $p->currentPage() === 1 && $p->count() === $expectedCount);
        }
        foreach (['0', '2', '1.5', 'abc'] as $invalid) {
            $list->set('jumpPage', $invalid)->call('jumpToPage')->assertHasErrors('jumpPage');
        }
        $list->set('pageSize', '500')->call('applyPageSize')->assertHasErrors('pageSize')->assertSet('perPage', 100);
        $list->set('statusFilter', 'inactive')->call('applyFilters')
            ->assertViewHas('promos', fn ($p): bool => $p->total() === 0)->assertSee('Belum ada kode promo yang cocok.');
    }

    public function test_owner_creates_new_customer_promo_that_works_for_guest_whatsapp(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        config(['features.customer_accounts' => false]);
        $this->form()->set('form.new_customers_only', true)->call('save')->assertHasNoErrors();
        $this->assertTrue(PromoCode::query()->sole()->new_customers_only);
        $this->assertTrue(app(PromoCodeService::class)->validate('HEMAT10', 10000, '081234567890')['valid']);
    }

    public function test_active_overview_includes_all_active_codes_and_ignores_list_filters(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        foreach (range(1, 21) as $i) {
            PromoCode::query()->create(['code' => 'ACTIVE'.$i, 'type' => 'fixed', 'value' => 1000,
                'starts_at' => now()->subHour(), 'is_active' => true]);
        }
        foreach ([['code' => 'OFF123', 'is_active' => false], ['code' => 'FUTURE123', 'starts_at' => now()->addHour()],
            ['code' => 'EXPIRED123', 'ends_at' => now()]] as $attributes) {
            PromoCode::query()->create(array_merge(['type' => 'fixed', 'value' => 1000, 'starts_at' => now()->subHour(), 'is_active' => true], $attributes));
        }
        $list = Livewire::test(PromoCodes::class)->set('search', 'OFF123')->set('statusFilter', 'inactive')->call('applyFilters')
            ->call('showActiveCodes')->assertSee('Seluruh kode promo aktif')
            ->assertViewHas('activeCodes', fn ($codes): bool => $codes->count() === 21
                && $codes->pluck('code')->contains('ACTIVE21') && ! $codes->pluck('code')->contains('OFF123'));
        $list->call('closeActiveCodes')->assertSet('showAllActive', false)->assertSet('search', 'OFF123')->assertSet('statusFilter', 'inactive');
        PromoCode::query()->update(['is_active' => false]);
        $list->call('showActiveCodes')->assertSee('Belum ada kode promo yang sedang aktif.');
    }

    public static function invalidForms(): array
    {
        return [['code', 'ABC'], ['code', 'BAD CODE'], ['code', str_repeat('A', 21)], ['value', 0], ['value', 101],
            ['max_discount', ''], ['quota', 0], ['per_customer_limit', 256], ['min_spend', -1], ['ends_at', '2026-12-02T09:00']];
    }

    #[DataProvider('invalidForms')]
    public function test_invalid_input_does_not_create_promo(string $field, mixed $value): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $this->form()->set('form.'.$field, $value)->call('save')->assertHasErrors('form.'.$field);
        $this->assertDatabaseCount('promo_codes', 0);
    }

    public function test_duplicate_codes_and_historical_code_changes_and_deletion_are_rejected(): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $this->form()->call('save')->assertHasNoErrors();
        $this->form()->call('save')->assertHasErrors('form.code');
        $promo = PromoCode::query()->sole();
        $promo->update(['used_count' => 2]);
        $edit = Livewire::test(PromoCodes::class, ['showForm' => true, 'promoId' => $promo->id]);
        $edit->set('form.code', 'NAMA123')->call('save')->assertHasErrors('form.code');
        $edit->set('form.code', $promo->code)->set('form.quota', 1)->call('save')->assertHasErrors('form.quota');
        Livewire::test(PromoCodes::class)->call('confirmDelete', $promo->id)->call('delete')->assertHasErrors('deletePromo');
        $this->assertSame('HEMAT10', $promo->refresh()->code);
        $this->assertModelExists($promo);
    }

    public function test_search_status_pagination_and_jump_use_current_filter(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        foreach (range(1, 25) as $i) {
            PromoCode::query()->create(['code' => 'DEMO'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'type' => 'fixed', 'value' => 1000, 'starts_at' => now()->subDay(), 'is_active' => $i !== 1]);
        }
        $list = Livewire::test(PromoCodes::class)->assertViewHas('promos', fn ($p): bool => $p->count() === 20)
            ->set('jumpPage', '2')->call('jumpToPage')->assertHasNoErrors()
            ->assertViewHas('promos', fn ($p): bool => $p->currentPage() === 2 && $p->count() === 5)
            ->set('search', 'DEMO01')->assertSee('DEMO01')->assertDontSee('DEMO02')
            ->assertViewHas('promos', fn ($p): bool => $p->currentPage() === 1 && $p->total() === 1)
            ->set('search', '')->set('statusFilter', 'inactive')->call('applyFilters')->assertSee('DEMO01')->assertDontSee('DEMO02');
        $list->set('pageSize', '50')->call('applyPageSize')->assertSet('perPage', 50);
        $list->set('jumpPage', '2')->call('jumpToPage')->assertHasErrors('jumpPage');
        $this->assertSame(DiscountStatus::Inactive, PromoCode::query()->where('code', 'DEMO01')->sole()->status());
    }
}
