<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\SiteContentSettings;
use App\Models\SiteContent;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiteContentSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_opens_the_content_editor(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SiteContentSettings::class)
            ->assertSuccessful()
            ->assertSee('Conteúdo do site')
            ->assertFormFieldExists('site__name')
            ->assertFormFieldExists('landing__books__prices_validated')
            ->assertFormFieldExists('landing__contact__email')
            ->assertFormFieldExists('landing__contact__whatsapp_number');
    }

    public function test_admin_saves_values_and_the_cache_is_refreshed(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(SiteContentSettings::class)
            ->fillForm([
                'site__name' => 'Laudi Teste',
                'landing__books__prices_validated' => true,
                'landing__contact__email' => 'apoio@laudimaison.app',
                'landing__contact__whatsapp_number' => '+244 900 000 000',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('site_contents', [
            'key' => 'site.name',
            'value' => 'Laudi Teste',
            'edited_by' => $admin->id,
        ]);
        $this->assertSame('Laudi Teste', SiteContent::get('site.name'));
        $this->assertTrue(SiteContent::get('landing.books.prices_validated'));
        $this->assertSame('apoio@laudimaison.app', SiteContent::get('landing.contact.email'));
        $this->assertSame('+244 900 000 000', SiteContent::get('landing.contact.whatsapp_number'));

        $this->actingAs($admin)
            ->get('/painel/site-content-settings')
            ->assertOk()
            ->assertSee('Laudi Teste');
    }

    public function test_invalid_urls_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SiteContentSettings::class)
            ->fillForm([
                'landing__hero__primary_url' => 'javascript:alert(1)',
            ])
            ->call('save')
            ->assertHasFormErrors(['landing__hero__primary_url']);

        $this->assertDatabaseCount('site_contents', 0);
    }

    public function test_invalid_support_email_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(SiteContentSettings::class)
            ->fillForm([
                'landing__contact__email' => 'nao-e-um-email',
            ])
            ->call('save')
            ->assertHasFormErrors(['landing__contact__email']);

        $this->assertDatabaseCount('site_contents', 0);
    }

    public function test_developer_reads_but_does_not_edit(): void
    {
        $developer = User::factory()->developer()->create();

        Livewire::actingAs($developer)
            ->test(SiteContentSettings::class)
            ->assertSuccessful()
            ->assertFormFieldExists('site__name', fn ($field): bool => $field->isDisabled());

        Livewire::actingAs($developer)
            ->test(SiteContentSettings::class)
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('site_contents', 0);
    }

    public function test_reader_cannot_open_the_editor(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel/site-content-settings')
            ->assertForbidden();
    }
}
