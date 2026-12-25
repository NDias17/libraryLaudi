<?php

namespace Tests\Feature\Filament;

use App\Enums\EbookStatus;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Ebooks\Pages\CreateEbook;
use App\Filament\Resources\Ebooks\Pages\EditEbook;
use App\Filament\Resources\Ebooks\Pages\ListEbooks;
use App\Filament\Resources\Ebooks\Pages\ViewEbook;
use App\Models\Ebook;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EbookResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_the_ebooks_list_with_the_catalogue_columns(): void
    {
        $ebook = Ebook::factory()->create([
            'title' => 'Livro Visível',
            'slug' => 'livro-visivel',
        ]);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$ebook])
            ->assertTableColumnExists('cover_path')
            ->assertTableColumnExists('title')
            ->assertTableColumnExists('slug')
            ->assertTableColumnExists('status')
            ->assertTableColumnExists('price_kz')
            ->assertTableColumnExists('page_count')
            ->assertTableColumnExists('preview_pages')
            ->assertTableColumnExists('updated_at')
            ->assertTableColumnDoesNotExist('original_path')
            ->assertTableColumnDoesNotExist('processing_error')
            ->assertSee('Livro Visível');
    }

    public function test_title_and_slug_can_be_searched(): void
    {
        $byTitle = Ebook::factory()->create([
            'title' => 'Livro Raro',
            'slug' => 'livro-raro',
        ]);
        $bySlug = Ebook::factory()->create([
            'title' => 'Outro Livro',
            'slug' => 'slug-distinto',
        ]);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->searchTable('Raro')
            ->assertCanSeeTableRecords([$byTitle])
            ->assertCanNotSeeTableRecords([$bySlug]);

        Livewire::test(ListEbooks::class)
            ->searchTable('slug-distinto')
            ->assertCanSeeTableRecords([$bySlug])
            ->assertCanNotSeeTableRecords([$byTitle]);
    }

    public function test_the_list_can_be_filtered_by_status(): void
    {
        $draft = Ebook::factory()->create();
        $published = Ebook::factory()->published()->create();

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->filterTable('status', EbookStatus::Rascunho->value)
            ->assertCanSeeTableRecords([$draft])
            ->assertCanNotSeeTableRecords([$published]);
    }

    public function test_slug_is_generated_from_the_title(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateEbook::class)
            ->set('data.title', 'O Pequeno Príncipe')
            ->assertFormSet(['slug' => 'o-pequeno-principe']);
    }

    public function test_admin_can_create_an_ebook(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateEbook::class)
            ->fillForm([
                'title' => 'Livro Novo',
                'slug' => 'livro-novo',
                'description' => 'Descrição de teste.',
                'price_kz' => 1500,
                'preview_pages' => 2,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('ebooks', [
            'title' => 'Livro Novo',
            'slug' => 'livro-novo',
            'description' => 'Descrição de teste.',
            'price_kz' => 1500,
            'preview_pages' => 2,
            'page_count' => 0,
            'status' => EbookStatus::Rascunho->value,
            'published_at' => null,
        ]);
    }

    public function test_admin_can_edit_an_ebook(): void
    {
        $ebook = Ebook::factory()->create([
            'title' => 'Título Antigo',
            'slug' => 'titulo-antigo',
            'price_kz' => 1000,
            'preview_pages' => 1,
        ]);

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->fillForm([
                'title' => 'Título Actualizado',
                'slug' => 'titulo-actualizado',
                'price_kz' => 2500,
                'preview_pages' => 3,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('ebooks', [
            'id' => $ebook->id,
            'title' => 'Título Actualizado',
            'slug' => 'titulo-actualizado',
            'price_kz' => 2500,
            'preview_pages' => 3,
        ]);
    }

    public function test_admin_can_view_an_ebook(): void
    {
        $ebook = Ebook::factory()->create(['title' => 'Livro a Consultar']);

        $this->actingAs($this->admin());

        Livewire::test(ViewEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Livro a Consultar');
    }

    public function test_slug_must_be_unique(): void
    {
        Ebook::factory()->create(['slug' => 'slug-repetido']);

        $this->actingAs($this->admin());

        Livewire::test(CreateEbook::class)
            ->fillForm([
                'title' => 'Outro Livro',
                'slug' => 'slug-repetido',
                'price_kz' => 1000,
                'preview_pages' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        $this->assertDatabaseCount('ebooks', 1);
    }

    public function test_negative_price_and_preview_pages_are_rejected(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateEbook::class)
            ->fillForm([
                'title' => 'Livro Inválido',
                'slug' => 'livro-invalido',
                'price_kz' => -1,
                'preview_pages' => -1,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'price_kz' => 'min',
                'preview_pages' => 'min',
            ]);

        $this->assertDatabaseCount('ebooks', 0);
    }

    public function test_title_is_required(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateEbook::class)
            ->fillForm([
                'title' => '',
                'slug' => 'sem-titulo',
                'price_kz' => 0,
                'preview_pages' => 0,
            ])
            ->call('create')
            ->assertHasFormErrors(['title' => 'required']);

        $this->assertDatabaseCount('ebooks', 0);
    }

    public function test_status_and_publication_date_are_read_only(): void
    {
        $ebook = Ebook::factory()->create();

        $this->actingAs($this->admin());

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertFormFieldExists('status', fn ($field): bool => $field->isDisabled())
            ->assertFormFieldExists('published_at', fn ($field): bool => $field->isDisabled());
    }

    public function test_the_resource_is_in_the_catalogue_navigation_group(): void
    {
        $this->assertSame('Catálogo', EbookResource::getNavigationGroup());
        $this->assertSame('Ebooks', EbookResource::getNavigationLabel());
        $this->assertSame('Ebooks', EbookResource::getPluralModelLabel());
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateEbook::class)
            ->fillForm([
                'title' => '',
                'slug' => 'sem-titulo',
                'price_kz' => 0,
                'preview_pages' => 0,
            ])
            ->call('create')
            ->assertHasFormErrors(['title'])
            ->assertSee('O título é obrigatório.');
    }

    public function test_private_paths_are_not_exposed_in_the_list_or_form(): void
    {
        $ebook = Ebook::factory()->create([
            'cover_path' => 'capas/capa-publica.jpg',
        ]);
        $ebook->forceFill([
            'original_path' => 'ebooks/privado/segredo.pdf',
            'processing_error' => 'detalhe privado do processamento',
        ])->save();

        $this->actingAs($this->admin());

        $this->get('/painel/ebooks')
            ->assertOk()
            ->assertDontSee('ebooks/privado/segredo.pdf')
            ->assertDontSee('detalhe privado do processamento');

        Livewire::test(EditEbook::class, ['record' => $ebook->getRouteKey()])
            ->assertFormFieldExists('cover_path')
            ->assertFormFieldDoesNotExist('original_path')
            ->assertFormFieldExists('processing_error', fn ($field): bool => $field->isDisabled())
            ->assertFormFieldExists('page_count', fn ($field): bool => $field->isDisabled())
            ->assertDontSee('ebooks/privado/segredo.pdf');
    }

    public function test_nested_ebook_pages_show_portuguese_breadcrumbs(): void
    {
        $ebook = Ebook::factory()->create([
            'title' => 'Manual de Campo',
            'slug' => 'manual-de-campo',
        ]);

        $this->actingAs($this->admin());

        $this->get('/painel/ebooks/create')
            ->assertOk()
            ->assertSeeInOrder(['Ebooks', 'Criar Ebook']);

        $this->get('/painel/ebooks/'.$ebook->slug)
            ->assertOk()
            ->assertSeeInOrder(['Ebooks', 'Manual de Campo']);

        $this->get('/painel/ebooks/'.$ebook->slug.'/edit')
            ->assertOk()
            ->assertSeeInOrder(['Ebooks', 'Manual de Campo'])
            ->assertSee('Guardar alterações');
    }

    public function test_the_ebook_list_has_no_breadcrumbs(): void
    {
        $this->actingAs($this->admin());

        $this->assertSame([], (new ListEbooks)->getBreadcrumbs());
    }

    public function test_the_ebook_list_can_be_filtered_with_the_status_tabs(): void
    {
        $published = Ebook::factory()->published()->create(['title' => 'Livro Publicado']);
        $failed = Ebook::factory()->create([
            'title' => 'Livro Falhado',
            'status' => EbookStatus::Falhou,
        ]);
        $draft = Ebook::factory()->create(['title' => 'Livro Rascunho']);

        $this->actingAs($this->admin());

        Livewire::test(ListEbooks::class)
            ->set('activeTab', 'publicados')
            ->assertCanSeeTableRecords([$published])
            ->assertCanNotSeeTableRecords([$failed, $draft]);

        Livewire::test(ListEbooks::class)
            ->set('activeTab', 'rascunhos')
            ->assertCanSeeTableRecords([$draft])
            ->assertCanNotSeeTableRecords([$published, $failed]);

        Livewire::test(ListEbooks::class)
            ->set('activeTab', 'com-falha')
            ->assertCanSeeTableRecords([$failed])
            ->assertCanNotSeeTableRecords([$published, $draft]);
    }

    public function test_admin_and_developer_can_access_the_resource(): void
    {
        $this->actingAs($this->admin())
            ->get('/painel/ebooks')
            ->assertOk();

        $this->actingAs(User::factory()->developer()->create())
            ->get('/painel/ebooks')
            ->assertOk();
    }

    public function test_reader_cannot_access_the_resource(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel/ebooks')
            ->assertForbidden();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
