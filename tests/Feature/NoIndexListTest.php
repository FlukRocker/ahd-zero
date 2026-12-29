<?php

namespace Tests\Feature;

use App\Models\EpisodePlayerUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NoIndexListTest extends TestCase
{
    use RefreshDatabase;

    private const NOINDEX = '<meta name="robots" content="noindex,follow">';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
        config(['noindex' => ['anime' => [], 'episodes' => []]]);
    }

    /** @return array{int,int,int} */
    private function seedSeries(): array
    {
        $animeId = DB::table('yu_anime_catagory')->insertGetId([
            'cat_title' => 'Listed Anime', 'cat_desc' => 'Synopsis.', 'cat_type' => 1, 'cat_update' => now(),
        ]);
        $ids = [];
        foreach ([1, 2] as $n) {
            $ids[] = $id = DB::table('yu_anime_list')->insertGetId([
                'catagory_id' => $animeId, 'list_title' => "ตอนที่ {$n}", 'uuid' => "uuid-{$n}",
                'list_url' => "https://example.com/watch/{$n}", 'adddate' => now(),
            ]);
            EpisodePlayerUrl::create([
                'list_id' => $id, 'watch_url' => "https://app.akuma-stream.com/watch/{$id}", 'resolved_at' => now(),
            ]);
        }

        return [$animeId, ...$ids];
    }

    public function test_a_listed_episode_is_noindexed_and_its_sibling_and_series_are_not(): void
    {
        [$animeId, $listed, $sibling] = $this->seedSeries();
        config(['noindex.episodes' => [$listed]]);

        $page = $this->get("/anime/{$animeId}/episode/{$listed}")->assertOk()->assertSee(self::NOINDEX, false);
        $this->assertSame(1, substr_count((string) $page->getContent(), '<meta name="robots"'));
        $page->assertSee('<iframe', false);

        $this->get("/anime/{$animeId}/episode/{$sibling}")->assertOk()->assertDontSee(self::NOINDEX, false);
        $this->get("/anime/{$animeId}")->assertOk()->assertDontSee(self::NOINDEX, false);
    }

    public function test_a_listed_series_is_noindexed_and_its_episodes_are_not(): void
    {
        [$animeId, $episode] = $this->seedSeries();
        config(['noindex.anime' => [$animeId]]);

        $page = $this->get("/anime/{$animeId}")->assertOk()->assertSee(self::NOINDEX, false);
        $this->assertSame(1, substr_count((string) $page->getContent(), '<meta name="robots"'));

        $this->get("/anime/{$animeId}/episode/{$episode}")->assertOk()->assertDontSee(self::NOINDEX, false);
    }

    public function test_listed_pages_are_left_out_of_the_sitemaps(): void
    {
        [$listedAnime, $listedEpisode, $sibling] = $this->seedSeries();
        [$otherAnime] = $this->seedSeries();
        config(['noindex' => ['anime' => [$listedAnime], 'episodes' => [$listedEpisode]]]);

        $anime = $this->get('/sitemap-anime.xml')->streamedContent();
        $this->assertStringNotContainsString("/anime/{$listedAnime}</loc>", $anime);
        $this->assertStringContainsString("/anime/{$otherAnime}</loc>", $anime);

        $episodes = $this->get('/sitemap-episodes-1.xml')->streamedContent();
        $this->assertStringNotContainsString("/episode/{$listedEpisode}</loc>", $episodes);
        $this->assertStringContainsString("/episode/{$sibling}</loc>", $episodes);
    }

    public function test_the_shipped_list_holds_unique_integer_ids(): void
    {
        $list = require config_path('noindex.php');

        foreach (['anime', 'episodes'] as $key) {
            $this->assertNotEmpty($list[$key]);
            $this->assertContainsOnlyInt($list[$key]);
            $this->assertSame($list[$key], array_values(array_unique($list[$key])));
        }
    }
}
