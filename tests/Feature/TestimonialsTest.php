<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\AdminUser;
use App\Models\CustomerLogo;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Role;
use App\Models\Testimonial;
use App\Services\GeminiTranslationService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TestimonialsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.nextjs.revalidation_secret' => '']);
    }

    public function test_public_reviews_use_project_selection_before_company_and_keep_each_review(): void
    {
        $company = $this->company('Company');
        $a = $this->project('a', $company);
        $b = $this->project('b', $company);
        $draft = $this->project('draft', $company, false);
        $outside = $this->project('outside', $this->company('Other'));
        $legacy = $this->project('legacy');
        $avatar = $this->avatar();
        $general = $this->review(['customer_logo_id' => $company->id, 'avatar_media_id' => $avatar->id]);
        $specific = $this->review(['customer_logo_id' => $company->id, 'project_id' => $a->id]);
        $standalone = $this->review();
        $onlyProject = $this->review(['project_id' => $b->id]);
        $this->review(['customer_logo_id' => $company->id, 'is_active' => false]);
        $draftReview = $this->review(['customer_logo_id' => $company->id, 'project_id' => $draft->id]);
        $specific->update(['order_column' => 0]);

        $this->getJson('/api/v1/testimonials?locale=en')->assertOk()
            ->assertJsonPath('data.0.id', $specific->id)
            ->assertJsonPath('data.0.project.slug', 'a-en')
            ->assertJsonPath('data.0.position', 'Təsisçi')
            ->assertJsonPath('data.0.body', 'Great work.')
            ->assertJsonPath('data.0.rating', 4)
            ->assertJsonPath('data.0.avatarUrl', null)
            ->assertJsonPath('data.1.id', $draftReview->id)
            ->assertJsonPath('data.1.project', null)
            ->assertJsonPath('data.3.id', $standalone->id)
            ->assertJsonPath('data.4.avatarUrl', $avatar->url)
            ->assertJsonCount(5, 'data');
        $this->getJson('/api/v1/projects/a-en?locale=en')->assertOk()
            ->assertJsonPath('data.testimonials.0.id', $specific->id)
            ->assertJsonPath('data.testimonials.1.id', $general->id)
            ->assertJsonCount(2, 'data.testimonials')
            ->assertJsonPath('data.relatedProjects.0.slug', 'b-en')
            ->assertJsonCount(1, 'data.relatedProjects');
        $this->getJson('/api/v1/projects/b')->assertOk()
            ->assertJsonPath('data.testimonials.0.id', $onlyProject->id)
            ->assertJsonPath('data.testimonials.1.id', $general->id)
            ->assertJsonCount(2, 'data.testimonials');

        foreach ([$outside, $legacy] as $project) {
            $this->getJson("/api/v1/projects/{$project->project_code}")->assertOk()
                ->assertJsonPath('data.testimonials', [])
                ->assertJsonPath('data.relatedProjects', []);
        }

        $this->getJson('/api/v1/projects/draft')->assertNotFound();
        $draft->update(['is_published' => true]);
        $this->getJson('/api/v1/projects/draft')->assertOk()->assertJsonCount(2, 'data.testimonials');
        $specific->update(['project_id' => $b->id]);
        $this->getJson('/api/v1/projects/a')->assertJsonCount(1, 'data.testimonials');
        $this->getJson('/api/v1/projects/b')->assertJsonCount(3, 'data.testimonials');
        $specific->update(['is_active' => false]);
        $this->getJson('/api/v1/projects/b')->assertJsonCount(2, 'data.testimonials');
        $draft->delete();
        $this->assertNull($draftReview->fresh()->project_id);
        $this->getJson('/api/v1/projects/a')->assertJsonCount(2, 'data.testimonials');
    }

    public function test_customer_name_specs_legacy_names_and_slug_aliases(): void
    {
        $company = $this->company('Initial name');
        $project = $this->project('first', $company);
        $this->project('legacy');
        $project->update(['specs' => ['az' => [
            ['label' => 'Müştəri', 'value' => 'Old value'],
            ['label' => 'Xidmət', 'value' => 'Saxlanılır'],
        ]], 'slug' => ['az' => 'new-first', 'en' => 'new-first-en']]);
        $company->update(['name' => 'New name', 'is_active' => false]);

        $this->getJson('/api/v1/projects/first')->assertOk()
            ->assertJsonPath('data.slug', 'new-first')
            ->assertJsonPath('data.client', 'New name')
            ->assertJsonPath('data.specs.0.value', 'New name')
            ->assertJsonPath('data.specs.1.value', 'Saxlanılır');
        $this->getJson('/api/v1/projects/first-en?locale=en')->assertOk()
            ->assertJsonPath('data.slug', 'new-first-en');
        $this->getJson('/api/v1/projects/legacy')->assertJsonPath('data.client', 'Legacy name');
        $this->getJson('/api/v1/projects')->assertJsonFragment(['id' => 'first', 'client' => 'New name']);

        $this->expectException(QueryException::class);
        $company->delete();
    }

    public function test_admin_form_validates_rating_and_company_and_accepts_two_reviews(): void
    {
        $this->admin(['view', 'create', 'update', 'delete']);
        $company = $this->company('Company');
        $other = $this->company('Other');
        $project = $this->project('project', $company);
        $project->update(['image' => $this->avatar()->id]);
        $input = [
            'author_name' => 'A. Client',
            'position' => ['az' => 'Təsisçi'],
            'body' => ['az' => 'Əla iş.'],
            'customer_logo_id' => $company->id,
        ];

        foreach ([null, 0, 6, 4.5] as $badRating) {
            Livewire::test(CreateTestimonial::class)->fillForm($input + ['rating' => $badRating])
                ->call('create')->assertHasFormErrors(['rating']);
        }

        Livewire::test(CreateTestimonial::class)
            ->fillForm(array_replace($input, ['rating' => 4, 'customer_logo_id' => $other->id, 'project_id' => $project->id]))
            ->call('create')->assertHasFormErrors(['project_id']);

        Livewire::test(CreateTestimonial::class)->assertSet('data.is_active', true)
            ->fillForm($input + ['rating' => 4, 'project_id' => $project->id])
            ->call('create')->assertHasNoFormErrors();
        Livewire::test(CreateTestimonial::class)->fillForm($input + ['rating' => 5, 'is_active' => false])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseCount('testimonials', 2);
        $first = Testimonial::query()->where('rating', 4)->firstOrFail();
        $second = Testimonial::query()->where('rating', 5)->firstOrFail();
        $this->assertTrue($first->is_active);
        $this->assertFalse($second->is_active);
        $this->assertNull($second->project_id);
        $this->assertSame(1, $second->order_column);
        $this->assertSame(2, $first->order_column);

        Livewire::test(EditTestimonial::class, ['record' => $first->id])
            ->set('data.customer_logo_id', $other->id)
            ->assertSet('data.project_id', null);
        Livewire::test(EditProject::class, ['record' => $project->id])
            ->fillForm(['customer_logo_id' => $other->id])
            ->call('save')->assertHasFormErrors(['customer_logo_id']);

        config(['services.nextjs.revalidation_secret' => 'test-secret', 'services.nextjs.url' => 'https://frontend.test']);
        Http::fake();
        Livewire::test(ListTestimonials::class)->call('reorderTable', [$first->id, $second->id]);
        $this->assertSame(1, $first->fresh()->order_column);
        $this->assertSame(2, $second->fresh()->order_column);
        Http::assertSent(fn ($request) => $request['tag'] === 'projects');

        Livewire::test(ListTestimonials::class)
            ->callAction(TestAction::make('delete')->table($first));
        $this->assertModelMissing($first);
    }

    public function test_view_only_admin_cannot_create_edit_or_reorder_reviews(): void
    {
        $first = $this->review();
        $second = $this->review();
        $this->admin(['view']);

        Livewire::test(ListTestimonials::class)->assertCanSeeTableRecords([$first, $second])
            ->call('reorderTable', [$first->id, $second->id]);
        $this->assertSame(1, $second->fresh()->order_column);
        Livewire::test(CreateTestimonial::class)->assertForbidden();
        Livewire::test(EditTestimonial::class, ['record' => $first->id])->assertForbidden();
    }

    public function test_admin_can_translate_testimonial_fields_and_save_the_translations(): void
    {
        $this->admin(['view', 'create']);
        $this->mock(GeminiTranslationService::class)
            ->shouldReceive('translateFields')
            ->once()
            ->with(['position' => 'Təsisçi', 'body' => "Əla iş.\nYenə əməkdaşlıq edərdik."])
            ->andReturn([
                'en' => ['position' => 'Founder', 'body' => "Great work.\nWe would work together again."],
                'ru' => ['position' => 'Основатель', 'body' => "Отличная работа.\nМы бы снова сотрудничали."],
            ]);

        $action = TestAction::make('translate_ai')->schemaComponent('testimonial-content', 'form');

        Livewire::test(CreateTestimonial::class)
            ->callAction($action)
            ->assertNotified('Tərcümə üçün məlumat yoxdur')
            ->fillForm([
                'author_name' => 'A. Client',
                'rating' => 4,
                'position' => ['az' => 'Təsisçi', 'en' => 'Old translation'],
                'body' => ['az' => "Əla iş.\nYenə əməkdaşlıq edərdik."],
            ])
            ->callAction($action)
            ->assertSet('data.position.en', 'Founder')
            ->assertSet('data.body.ru', "Отличная работа.\nМы бы снова сотрудничали.")
            ->assertSet('data.body.az', "Əla iş.\nYenə əməkdaşlıq edərdik.")
            ->call('create')
            ->assertHasNoFormErrors();

        $this->getJson('/api/v1/testimonials?locale=en')->assertJsonPath('data.0.position', 'Founder')
            ->assertJsonPath('data.0.body', "Great work.\nWe would work together again.");
        $this->getJson('/api/v1/testimonials?locale=ru')->assertJsonPath('data.0.position', 'Основатель')
            ->assertJsonPath('data.0.body', "Отличная работа.\nМы бы снова сотрудничали.");
    }

    public function test_admin_manages_project_assignment_from_the_testimonial_form(): void
    {
        $this->admin(['view', 'update']);
        $company = $this->company('Company');
        $a = $this->project('a', $company);
        $b = $this->project('b', $company);
        $general = $this->review(['customer_logo_id' => $company->id]);

        Livewire::test(EditProject::class, ['record' => $a->id])
            ->assertDontSee('Layihəyə aid rəylər');

        Livewire::test(EditTestimonial::class, ['record' => $general->id])
            ->fillForm(['project_id' => $a->id])
            ->call('save')->assertHasNoFormErrors();
        $this->assertEquals($a->id, $general->fresh()->project_id);
        $this->getJson('/api/v1/projects/b')->assertJsonCount(0, 'data.testimonials');

        Livewire::test(EditTestimonial::class, ['record' => $general->id])
            ->fillForm(['project_id' => null])
            ->call('save')->assertHasNoFormErrors();
        $this->assertNull($general->fresh()->project_id);
        $this->getJson('/api/v1/projects/b')->assertJsonPath('data.testimonials.0.id', $general->id);
    }

    public function test_backfill_links_unique_legacy_names_and_preserves_manual_choices(): void
    {
        $company = $this->company('Legacy name');
        $manualChoice = $this->company('Another customer');
        $this->company('Duplicate');
        $this->company('Duplicate');
        $unique = $this->project('unique');
        $duplicate = $this->project('duplicate');
        $missing = $this->project('missing');
        $manual = $this->project('manual', $manualChoice);
        $unique->update(['client' => ' Legacy name ']);
        $duplicate->update(['client' => 'Duplicate']);
        $missing->update(['client' => 'Missing']);
        $manual->update(['client' => 'Legacy name']);

        $migration = require database_path('migrations/2026_12_08_000003_backfill_project_customers.php');
        $migration->up();
        $migration->up();

        $this->assertEquals($company->id, $unique->fresh()->customer_logo_id);
        $this->assertNull($duplicate->fresh()->customer_logo_id);
        $this->assertNull($missing->fresh()->customer_logo_id);
        $this->assertEquals($manualChoice->id, $manual->fresh()->customer_logo_id);
    }

    public function test_new_records_go_first_and_normalize_gaps_without_changing_existing_order(): void
    {
        $existingReview = $this->review(['is_active' => false]);
        $secondReview = $this->review();
        $existingReview->update(['order_column' => 0]);
        $secondReview->update(['order_column' => 7]);
        $newReview = $this->review();

        $this->assertTrue($newReview->fresh()->is_active);
        $this->assertFalse($existingReview->fresh()->is_active);
        $this->assertSame(1, $newReview->order_column);
        $this->assertSame(2, $existingReview->fresh()->order_column);
        $this->assertSame(3, $secondReview->fresh()->order_column);

        $oldProject = $this->project('old');
        $secondProject = $this->project('later');
        $oldProject->update(['order_column' => 0]);
        $secondProject->update(['order_column' => 7]);
        $newProject = $this->project('new');

        $this->assertSame(1, $newProject->order_column);
        $this->assertSame(2, $oldProject->fresh()->order_column);
        $this->assertSame(3, $secondProject->fresh()->order_column);
        $this->getJson('/api/v1/projects')->assertJsonPath('data.0.id', 'new');
    }

    public function test_reordering_hundreds_of_reviews_uses_batched_updates(): void
    {
        $records = array_map(fn (int $number) => [
            'author_name' => "Client {$number}",
            'position' => '{"az":"Təsisçi"}',
            'body' => '{"az":"Əla iş."}',
            'rating' => 4,
            'order_column' => $number * 2 + 1,
        ], range(1, 750));

        DB::table('testimonials')->insert($records);
        $previousOrder = Testimonial::ordered()->pluck('id')->all();

        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $review = $this->review();
            $updates = collect(DB::getQueryLog())
                ->filter(fn (array $entry) => str_starts_with(strtolower($entry['query']), 'update '));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $this->assertCount(2, $updates);
        $this->assertSame([$review->id, ...$previousOrder], Testimonial::ordered()->pluck('id')->all());
        $this->assertSame(range(1, 751), Testimonial::ordered()->pluck('order_column')->all());
    }

    private function admin(array $permissions): void
    {
        $role = Role::create(['name' => 'editor', 'display_name' => 'Editor']);
        foreach ($permissions as $action) {
            $role->permissions()->attach(Permission::create([
                'name' => "testimonial_resource_{$action}",
                'display_name' => $action,
                'module' => 'TestimonialResource',
            ]));
        }

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(AdminUser::create([
            'name' => 'Editor',
            'email' => 'editor@example.test',
            'password' => 'testing',
            'role_id' => $role->id,
        ]), 'admin');
    }

    private function company(string $name): CustomerLogo
    {
        return CustomerLogo::create(['name' => $name, 'light_logo' => 'light.png', 'dark_logo' => 'dark.png']);
    }

    private function project(string $code, ?CustomerLogo $company = null, bool $published = true): Project
    {
        $category = ProjectCategory::create([
            'name' => ['az' => 'Veb'],
            'slug' => ['az' => "veb-{$code}"],
        ]);

        return Project::create([
            'project_code' => $code,
            'title' => ['az' => $code],
            'slug' => ['az' => $code, 'en' => "{$code}-en"],
            'description' => ['az' => 'Layihə'],
            'category_id' => $category->id,
            'client' => 'Legacy name',
            'customer_logo_id' => $company?->id,
            'is_published' => $published,
        ]);
    }

    private function review(array $attributes = []): Testimonial
    {
        return Testimonial::create($attributes + [
            'author_name' => 'A. Client',
            'position' => ['az' => 'Təsisçi'],
            'body' => ['az' => 'Əla iş.', 'en' => 'Great work.'],
            'rating' => 4,
        ]);
    }

    private function avatar(): Media
    {
        return Media::withoutEvents(fn () => Media::create([
            'disk' => 'public',
            'name' => 'avatar',
            'path' => 'media/avatar.png',
            'type' => 'image/png',
            'ext' => 'png',
        ]));
    }
}
