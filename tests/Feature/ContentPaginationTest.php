<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContentPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_pagination_uses_eight_items_and_counts_the_filtered_collection(): void
    {
        $category = DB::table('project_categories')->insertGetId([
            'name' => '{"az":"Veb sayt"}',
            'slug' => '{"az":"veb-sayt","en":"website"}',
        ]);

        DB::table('projects')->insert(array_map(fn (int $number) => [
            'project_code' => "project-{$number}",
            'title' => json_encode(['az' => "Project {$number}"]),
            'description' => '{"az":"Layihə"}',
            'client' => 'Example',
            'order_column' => $number,
            'is_published' => $number !== 12,
            'is_featured' => $number <= 9,
            'category_id' => $number <= 10 ? $category : null,
        ], range(1, 12)));

        $this->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('meta', ['currentPage' => 1, 'lastPage' => 2, 'perPage' => 8, 'total' => 11]);
        $this->getJson('/api/v1/projects?locale=en&category=website&featured=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 'project-9')
            ->assertJsonPath('meta', ['currentPage' => 2, 'lastPage' => 2, 'perPage' => 8, 'total' => 9]);
    }

    public function test_blog_pagination_handles_requested_page_size_and_empty_pages(): void
    {
        DB::table('blog_posts')->insert(array_map(fn (int $number) => [
            'title' => json_encode(['az' => "Article {$number}"]),
            'slug' => json_encode(['az' => "article-{$number}"]),
            'order_column' => $number,
        ], range(1, 10)));

        $this->getJson('/api/v1/blog?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'article-9')
            ->assertJsonPath('meta', ['currentPage' => 2, 'lastPage' => 2, 'perPage' => 8, 'total' => 10]);
        $this->getJson('/api/v1/blog?page=2&per_page=3')
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.slug', 'article-4')
            ->assertJsonPath('meta.lastPage', 4);
        $this->getJson('/api/v1/blog?page=3')
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.currentPage', 3)
            ->assertJsonPath('meta.lastPage', 2);
    }
}
