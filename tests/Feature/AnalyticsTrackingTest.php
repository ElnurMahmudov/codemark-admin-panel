<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\TopPagesWidget;
use App\Models\AdminUser;
use App\Models\BlogPost;
use App\Models\Project;
use App\Models\Role;
use App\Models\SiteVisit;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnalyticsTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.nextjs.revalidation_secret' => '']);
    }

    public function test_ai_sources_are_recorded_from_campaign_links_and_browser_referrers(): void
    {
        $this->postJson('/api/v1/analytics/track', [
            'url' => '/en/projects?utm_source=chatgpt.com',
        ])->assertOk();

        $this->postJson('/api/v1/analytics/track', [
            'url' => '/ru/proekty?utm_source=google_gemini',
            'referer' => 'https://www.google.com/',
        ])->assertOk();

        $this->postJson('/api/v1/analytics/track', [
            'url' => '/bloq',
            'referer' => 'https://gemini.google.com/app',
        ])->assertOk();

        $this->postJson('/api/v1/analytics/track', [
            'url' => '/layiheler',
            'referer' => 'android-app://com.google.android.apps.bard',
        ])->assertOk();

        $this->postJson('/api/v1/analytics/track', ['url' => '/'], ['Referer' => 'https://chat.openai.com/'])->assertOk();
        $this->postJson('/api/v1/analytics/track', ['url' => '/faq', 'referer' => 'https://www.google.com/'])->assertOk();
        $this->postJson('/api/v1/analytics/track', ['url' => '/elaqe', 'referer' => 'https://codemark.az/'])->assertOk();

        $this->assertSame(5, SiteVisit::fromAi()->count());
        $this->assertSame(1, SiteVisit::fromGoogle()->count());
        $this->assertSame(0, SiteVisit::fromSocial()->count());
        $this->assertSame(1, SiteVisit::direct()->count());
        $this->assertSame('Google Gemini', SiteVisit::categorizeReferer('gemini.google.com')['label']);
        $this->assertDatabaseHas('site_visits', ['url' => '/en/projects', 'referer' => 'chatgpt.com']);
        $this->assertDatabaseHas('site_visits', ['url' => '/ru/proekty', 'referer' => 'gemini.google.com']);
    }

    public function test_only_browser_tracking_records_views_for_localized_project_and_blog_routes(): void
    {
        $project = $this->project();
        $post = BlogPost::create([
            'title' => ['az' => 'Bloq məqaləsi'],
            'slug' => ['az' => 'meqale', 'en' => 'article', 'ru' => 'statya'],
        ]);

        $this->getJson('/api/v1/projects/dynamic-platform?locale=en')->assertOk();
        $this->getJson('/api/v1/blog/article?locale=en')->assertOk();
        $this->assertDatabaseCount('site_visits', 0);

        $this->postJson('/api/v1/analytics/track', ['url' => '/en/projects/dynamic-platform?utm_source=chatgpt'])->assertOk();
        $this->postJson('/api/v1/analytics/track', ['url' => '/ru/proekty/dinamicheskaya-platforma'])->assertOk();
        $this->postJson('/api/v1/analytics/track', ['url' => '/ru/blog/statya'])->assertOk();
        $this->postJson('/api/v1/analytics/track', ['url' => '/bloq/kateqoriya/meqale'])->assertOk();

        $this->assertSame(2, $project->fresh()->views_count);
        $this->assertSame(1, $post->fresh()->views_count);
        $this->assertDatabaseHas('site_visits', ['url' => '/ru/blog/statya', 'visitable_id' => $post->id, 'visitable_type' => BlogPost::class]);
        $this->assertDatabaseHas('site_visits', ['url' => '/bloq/kateqoriya/meqale', 'visitable_id' => null]);
    }

    public function test_dashboard_uses_current_month_and_displays_titles_for_historical_api_paths(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->startOfDay());
        $role = Role::create(['name' => 'super_admin', 'display_name' => 'Super Admin']);
        $this->actingAs(AdminUser::create([
            'name' => 'Admin',
            'email' => 'analytics@example.test',
            'password' => 'testing',
            'role_id' => $role->id,
        ]), 'admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $project = $this->project();
        $project->visits()->create(['url' => '/api/v1/projects/dynamic-platform', 'ip_hash' => 'historic']);
        $this->postJson('/api/v1/analytics/track', ['url' => '/ru/proekty/dinamicheskaya-platforma'])->assertOk();
        SiteVisit::query()->forceCreate(['url' => '/last-month', 'created_at' => now()->subMonth()]);

        Livewire::test(Dashboard::class)
            ->assertSet('filters.period', 'this_month')
            ->assertSet('filters.startDate', fn ($date) => Carbon::parse($date)->toDateString() === '2026-12-01')
            ->assertSet('filters.endDate', fn ($date) => Carbon::parse($date)->toDateString() === '2026-12-31');

        $table = Livewire::test(TopPagesWidget::class)
            ->assertSee('Dinamik Platforma')
            ->assertDontSee('/api/v1/projects/dynamic-platform')
            ->assertDontSee('Last Month');
        $records = $table->instance()->getTableRecords();
        $this->assertCount(1, $records);
        $this->assertSame(2, (int) $records->first()->visits_count);
        $this->assertSame(2, (int) $records->first()->unique_count);
        $this->assertSame('Dinamik Platforma', SiteVisit::resolvePageInfo('/api/v1/projects/dynamic-platform')['name']);
    }

    private function project(): Project
    {
        return Project::create([
            'project_code' => 'dynamic',
            'title' => ['az' => 'Dinamik Platforma'],
            'description' => ['az' => 'Layihə'],
            'client' => 'Codemark',
            'slug' => ['az' => 'dinamik-platforma', 'en' => 'dynamic-platform', 'ru' => 'dinamicheskaya-platforma'],
            'is_published' => true,
        ]);
    }
}
