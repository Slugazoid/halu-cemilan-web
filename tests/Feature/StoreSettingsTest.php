<?php

namespace Tests\Feature;

use App\Livewire\Admin\StoreSettings;
use App\Models\Admin;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StoreSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
    }

    public function test_whatsapp_number_must_be_an_indonesian_mobile_number(): void
    {
        Livewire::test(StoreSettings::class, ['section' => 'pengaturan'])
            ->set('fields.whatsapp_number', '022123456')
            ->call('save')
            ->assertHasErrors('fields.whatsapp_number')
            ->assertSee('Nomor WhatsApp harus diawali 628');
    }

    public function test_order_code_prefix_is_uppercased_and_defaults_to_hlu(): void
    {
        foreach (['ab' => 'AB', '' => 'HLU'] as $input => $expected) {
            Livewire::test(StoreSettings::class, ['section' => 'pengaturan'])
                ->set('fields.whatsapp_number', '081234567890')
                ->set('fields.order_code_prefix', $input)
                ->call('save')
                ->assertHasNoErrors();

            $this->assertSame($expected, StoreSetting::query()->sole()->order_code_prefix);
        }
    }

    public function test_button_labels_can_be_changed_and_fall_back_to_defaults(): void
    {
        StoreSetting::query()->sole()->forceFill(['name' => 'Toko', 'is_published' => true])->save();
        $this->get(route('home'))->assertOk()->assertSee('Jelajahi Cemilan');

        Livewire::test(StoreSettings::class, ['section' => 'pengaturan'])
            ->set('fields.whatsapp_number', '081234567890')
            ->set('buttonLabels.view_menu', 'Cek camilan')
            ->call('save')
            ->assertHasNoErrors();

        $this->get(route('home'))->assertOk()->assertSee('Cek camilan')->assertDontSee('Jelajahi Cemilan');
        $this->assertSame('Pesan via WhatsApp', StoreSetting::query()->sole()->buttonLabel('order_whatsapp'));

        Livewire::test(StoreSettings::class, ['section' => 'pengaturan'])
            ->assertSet('buttonLabels.view_menu', 'Cek camilan')
            ->set('buttonLabels.view_menu', '  ')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(StoreSetting::query()->sole()->custom_labels);
    }

    public function test_button_label_longer_than_40_characters_is_rejected(): void
    {
        Livewire::test(StoreSettings::class, ['section' => 'pengaturan'])
            ->set('fields.whatsapp_number', '081234567890')
            ->set('buttonLabels.view_menu', str_repeat('a', 41))
            ->call('save')
            ->assertHasErrors('buttonLabels.view_menu');
    }
}
