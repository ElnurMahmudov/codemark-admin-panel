<?php

namespace Tests\Feature;

use App\Filament\Resources\BlogPosts\Pages\ListBlogPosts;
use App\Models\AdminUser;
use App\Models\BlogPost;
use App\Models\Role;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class BlogPostOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_article_is_first_and_existing_positions_are_updated_in_batches(): void
    {
        config(['services.nextjs.revalidation_secret' => '']);

        DB::table('blog_posts')->insert(array_map(fn (int $number) => [
            'title' => '{"az":"Məqalə"}',
            'slug' => json_encode(['az' => "article-{$number}"]),
            'order_column' => $number * 2 + 1,
        ], range(1, 550)));
        $previousOrder = BlogPost::ordered()->pluck('id')->all();

        DB::enableQueryLog();
        try {
            $article = $this->article('new-article', '2026-12-01');
            $updates = collect(DB::getQueryLog())
                ->filter(fn (array $entry) => str_starts_with(strtolower($entry['query']), 'update '));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $this->assertCount(2, $updates);
        $this->assertSame([$article->id, ...$previousOrder], BlogPost::ordered()->pluck('id')->all());
        $this->assertSame(range(1, 551), BlogPost::ordered()->pluck('order_column')->all());
        $this->getJson('/api/v1/blog')->assertOk()->assertJsonPath('data.0.slug', 'new-article');
    }

    public function test_filament_reordering_updates_public_blog_order_and_invalidates_cache(): void
    {
        config(['services.nextjs.revalidation_secret' => '']);
        $first = $this->article('first', '2026-12-02');
        $second = $this->article('second', '2026-12-01');
        $role = Role::create(['name' => 'super_admin', 'display_name' => 'Super Admin']);
        $this->actingAs(AdminUser::create([
            'name' => 'Editor',
            'email' => 'editor@example.test',
            'password' => 'testing',
            'role_id' => $role->id,
        ]), 'admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        config(['services.nextjs.revalidation_secret' => 'test-secret', 'services.nextjs.url' => 'https://frontend.test']);
        Http::fake();
        Livewire::test(ListBlogPosts::class)
            ->assertCanSeeTableRecords([$second, $first], inOrder: true)
            ->call('reorderTable', [$first->id, $second->id])
            ->assertCanSeeTableRecords([$first, $second], inOrder: true);

        Http::assertSent(fn ($request) => $request['tag'] === 'blog');
        $this->getJson('/api/v1/blog')->assertJsonPath('data.0.slug', 'first');
        $second->update(['published_at' => '2026-12-03']);
        $this->getJson('/api/v1/blog?sort=latest')->assertJsonPath('data.0.slug', 'second');
    }

    private function article(string $slug, string $date): BlogPost
    {
        return BlogPost::create([
            'title' => ['az' => $slug],
            'slug' => ['az' => $slug],
            'is_published' => true,
            'published_at' => $date,
        ]);
    }
}
