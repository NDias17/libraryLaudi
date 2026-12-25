<?php

namespace Tests\Feature\Filament;

use App\Enums\EbookStatus;
use App\Filament\Widgets\AdminShortcuts;
use App\Filament\Widgets\DeveloperShortcuts;
use App\Filament\Widgets\EbooksNeedingAttention;
use App\Filament\Widgets\PendingPurchases;
use App\Filament\Widgets\RecentNotifications;
use App\Filament\Widgets\StaffOnboarding;
use App\Filament\Widgets\SystemStatus;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_the_editorial_dashboard_and_not_the_technical_one(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Laura Teste']);

        $this->actingAs($admin)
            ->get('/painel')
            ->assertOk()
            ->assertSee('Olá, Laura')
            ->assertSee('As compras por validar')
            ->assertDontSee('Estado do sistema');

        $this->assertTrue(StaffOnboarding::canView());
        $this->assertTrue(PendingPurchases::canView());
        $this->assertTrue(EbooksNeedingAttention::canView());
        $this->assertTrue(AdminShortcuts::canView());
        $this->assertTrue(RecentNotifications::canView());
        $this->assertFalse(DeveloperShortcuts::canView());
        $this->assertFalse(SystemStatus::canView());
    }

    public function test_dashboard_widgets_are_rendered_without_lazy_loading(): void
    {
        foreach ([
            PendingPurchases::class,
            EbooksNeedingAttention::class,
            RecentNotifications::class,
            StaffOnboarding::class,
            AdminShortcuts::class,
            SystemStatus::class,
            DeveloperShortcuts::class,
        ] as $widget) {
            $this->assertFalse($widget::isLazyLoaded(), $widget);
        }

        $this->actingAs(User::factory()->admin()->create())
            ->get('/painel')
            ->assertOk()
            ->assertSee('Sem compras por validar')
            ->assertSee('Nada à espera')
            ->assertSee('Ainda sem notificações');
    }

    public function test_developer_sees_the_technical_dashboard_and_not_the_editorial_one(): void
    {
        $this->actingAs(User::factory()->developer()->create())
            ->get('/painel')
            ->assertOk()
            ->assertSee('Estado do sistema')
            ->assertSee('sem dados de leitoras')
            ->assertDontSee('As compras por validar');

        $this->assertTrue(StaffOnboarding::canView());
        $this->assertTrue(SystemStatus::canView());
        $this->assertTrue(DeveloperShortcuts::canView());
        $this->assertTrue(EbooksNeedingAttention::canView());
        $this->assertFalse(PendingPurchases::canView());
        $this->assertFalse(AdminShortcuts::canView());
        $this->assertFalse(RecentNotifications::canView());
    }

    public function test_a_reader_sees_no_widget_at_all(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertFalse(StaffOnboarding::canView());
        $this->assertFalse(PendingPurchases::canView());
        $this->assertFalse(EbooksNeedingAttention::canView());
        $this->assertFalse(AdminShortcuts::canView());
        $this->assertFalse(DeveloperShortcuts::canView());
        $this->assertFalse(RecentNotifications::canView());
        $this->assertFalse(SystemStatus::canView());
    }

    public function test_a_reader_cannot_open_the_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel')
            ->assertForbidden();
    }

    public function test_pending_purchases_widget_lists_only_purchases_awaiting_validation(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $pending = Purchase::factory()->emValidacao()->create(['reference_code' => 'LM-VALIDAR1']);
        $approved = Purchase::factory()->approved()->create(['reference_code' => 'LM-APROVADA']);

        Livewire::test(PendingPurchases::class)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$approved])
            ->assertSee('LM-VALIDAR1')
            ->assertDontSee('LM-APROVADA');
    }

    public function test_pending_purchases_widget_shows_an_empty_state(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(PendingPurchases::class)
            ->assertSee('Sem compras por validar');
    }

    public function test_ebooks_widget_lists_processing_and_failed_books_only(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $processing = Ebook::factory()->processing()->create(['title' => 'PDF em fila']);
        $failed = Ebook::factory()->create([
            'title' => 'PDF falhado',
            'status' => EbookStatus::Falhou,
        ]);
        $published = Ebook::factory()->published()->create(['title' => 'Livro publicado']);

        Livewire::test(EbooksNeedingAttention::class)
            ->assertCanSeeTableRecords([$processing, $failed])
            ->assertCanNotSeeTableRecords([$published]);
    }

    public function test_system_status_shows_queue_storage_and_versions_without_reader_data(): void
    {
        $reader = User::factory()->create(['email' => 'leitora-privada@example.com']);
        Purchase::factory()->emValidacao()->create(['user_id' => $reader->id]);

        $this->actingAs(User::factory()->developer()->create());

        Livewire::test(SystemStatus::class)
            ->assertSee('Fila')
            ->assertSee('Falhas na fila')
            ->assertSee('Armazenamento')
            ->assertSee('Versões')
            ->assertDontSee('leitora-privada@example.com');
    }

    public function test_shortcuts_point_to_existing_panel_pages(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(AdminShortcuts::class)
            ->assertSee('Ebooks')
            ->assertSee('Compras')
            ->assertSee('Conteúdo do site')
            ->assertSee('Regras de leitura')
            ->assertDontSee('Utilizadores');

        $this->actingAs(User::factory()->developer()->create());

        Livewire::test(DeveloperShortcuts::class)
            ->assertSee('Ebooks e PDFs')
            ->assertSee('Atalhos técnicos')
            ->assertDontSee('Compras');
    }

    public function test_admin_onboarding_mentions_upload_publish_and_purchase_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/painel')
            ->assertOk()
            ->assertSee('Primeiros passos no painel')
            ->assertSee('Carregar um Ebook')
            ->assertSee('Publicar')
            ->assertSee('Validar compras');

        Livewire::test(StaffOnboarding::class)
            ->assertSee('Primeiros passos no painel')
            ->assertSee('Validar compras');
    }

    public function test_developer_onboarding_omits_purchases(): void
    {
        $developer = User::factory()->developer()->create();

        $this->actingAs($developer)
            ->get('/painel')
            ->assertOk()
            ->assertSee('Primeiros passos técnicos')
            ->assertSee('Carregar um PDF')
            ->assertSee('Publicar')
            ->assertDontSee('Validar compras')
            ->assertDontSee('As compras por validar');

        Livewire::test(StaffOnboarding::class)
            ->assertSee('Primeiros passos técnicos')
            ->assertDontSee('Compras');
    }

    public function test_staff_can_dismiss_panel_onboarding_and_it_stays_hidden(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(StaffOnboarding::class)
            ->assertSee('Primeiros passos no painel')
            ->call('dismiss')
            ->assertDontSee('Primeiros passos no painel');

        $admin->refresh();

        $this->assertTrue($admin->hasDismissedOnboarding(User::ONBOARDING_STAFF_PANEL));
        $this->assertFalse(StaffOnboarding::canView());

        $this->get('/painel')
            ->assertOk()
            ->assertDontSee('Primeiros passos no painel');
    }

    public function test_notifications_widget_has_an_empty_state(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(RecentNotifications::class)
            ->assertSee('Ainda sem notificações');
    }

    public function test_notifications_widget_lists_only_the_current_users_notifications(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $admin->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => 'qa.notification',
            'data' => ['title' => 'Compra revista', 'body' => 'A compra LM-1 foi aprovada.'],
            'read_at' => null,
        ]);

        $otherAdmin->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => 'qa.notification',
            'data' => ['title' => 'Aviso de outra conta'],
            'read_at' => null,
        ]);

        $this->actingAs($admin);

        Livewire::test(RecentNotifications::class)
            ->assertSee('Compra revista')
            ->assertSee('A compra LM-1 foi aprovada.')
            ->assertDontSee('Aviso de outra conta');
    }

    public function test_system_status_reports_unavailable_when_queue_queries_fail(): void
    {
        $this->actingAs(User::factory()->developer()->create());

        DB::shouldReceive('table')->andThrow(new \RuntimeException('tabela indisponível'));

        Livewire::test(SystemStatus::class)
            ->assertSee('Indisponível')
            ->assertSee('Não foi possível consultar a fila')
            ->assertSee('Não foi possível consultar as falhas')
            ->assertDontSee('Sem trabalhos à espera')
            ->assertDontSee('Nenhuma falha registada');
    }
}
