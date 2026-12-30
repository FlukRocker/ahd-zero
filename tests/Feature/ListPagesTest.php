<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
    }

    private function makeAnime(string $title, int $type = 1): int
    {
        return DB::table('yu_anime_catagory')->insertGetId([
            'cat_title' => $title,
            'cat_type' => $type,
            'cat_update' => now(),
        ]);
    }

    public function test_category_page_renders_matching_anime_with_breadcrumb(): void
    {
        $this->makeAnime('Sub Anime One', 1);
        $this->makeAnime('Dub Anime Two', 2);

        $response = $this->get('/category/1');

        $response->assertOk();
        $response->assertViewIs('category');
        $response->assertSee('Sub Anime One', false);
        $response->assertSee('ซับไทย', false);
        // Breadcrumb JSON-LD present.
        $response->assertSee('BreadcrumbList', false);
        $response->assertDontSee('id="app" data-page', false);
    }

    public function test_search_page_is_noindex_and_shows_results(): void
    {
        $this->makeAnime('Findable Naruto Title', 1);

        $response = $this->get('/search/results?q=Naruto');

        $response->assertOk();
        $response->assertViewIs('search');
        $response->assertSee('Findable Naruto Title', false);
        $response->assertSee('noindex,follow', false);
    }
}
