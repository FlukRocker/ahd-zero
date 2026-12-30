<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnimeDetailPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
    }

    public function test_anime_detail_renders_server_side_with_episodes_and_schema(): void
    {
        $id = DB::table('yu_anime_catagory')->insertGetId([
            'cat_title' => 'Detailed Anime Title',
            'cat_desc' => '<p>A great synopsis for the anime.</p>',
            'cat_type' => 1,
            'anime_status' => 'Finished Airing',
            'episodes' => 12,
            'cat_update' => now(),
        ]);
        DB::table('yu_anime_list')->insert([
            ['catagory_id' => $id, 'list_title' => 'ตอนที่ 1', 'uuid' => 'u1', 'adddate' => now()],
            ['catagory_id' => $id, 'list_title' => 'ตอนที่ 2', 'uuid' => 'u2', 'adddate' => now()],
        ]);

        $response = $this->get('/anime/'.$id);

        $response->assertOk();
        $response->assertViewIs('anime');
        // Server-rendered content.
        $response->assertSee('Detailed Anime Title', false);
        $response->assertSee('A great synopsis for the anime.', false);
        // Episode links to the watch route.
        $response->assertSee('/anime/'.$id.'/episode/', false);
        $response->assertSee('ตอนที่ 1', false);
        // SEO: TVSeries + breadcrumb JSON-LD, and no Inertia shell.
        $response->assertSee('TVSeries', false);
        $response->assertSee('BreadcrumbList', false);
        $response->assertDontSee('id="app" data-page', false);
    }

    public function test_the_episode_list_button_jumps_to_the_episode_list(): void
    {
        $id = DB::table('yu_anime_catagory')->insertGetId([
            'cat_title' => 'Button Anime',
            'cat_type' => 1,
            'cat_update' => now(),
        ]);
        DB::table('yu_anime_list')->insert([
            ['catagory_id' => $id, 'list_title' => 'ตอนที่ 1', 'uuid' => 'u1', 'adddate' => now()],
        ]);

        $html = $this->get('/anime/'.$id)->getContent();

        $this->assertStringContainsString('<a href="#episodes" class="btn btn-primary">▶ รายชื่อตอน</a>', $html);
        $this->assertStringContainsString('<section id="episodes"', $html);
        $this->assertStringNotContainsString('ดูตอนนี้', $html);
    }

    public function test_missing_anime_returns_404(): void
    {
        $this->get('/anime/99999')->assertStatus(404);
    }

    /**
     * A sub and a dub record share one synopsis and differ only in the variant
     * word at the very end of the title, so both the <title> and the meta
     * description used to come out identical for the pair.
     *
     * @return array{0:string,1:string}
     */
    private function seoFor(string $catTitle): array
    {
        $id = DB::table('yu_anime_catagory')->insertGetId([
            'cat_title' => $catTitle,
            'cat_desc' => '<p>เรื่องราวของ ไคลน์ โมเรตติ&nbsp;ยังเป็นสมาชิก</p>',
            'cat_type' => 1,
            'cat_update' => now(),
        ]);

        $html = $this->get("/anime/{$id}")->getContent();
        preg_match('#<title>(.*?)</title>#s', $html, $t);
        preg_match('#<meta name="description" content="(.*?)"#s', $html, $d);

        // Returned raw, exactly as served: the entity bug was a double escape
        // ("&amp;amp;nbsp;"), which decoding here would hide.
        return [$t[1] ?? '', $d[1] ?? ''];
    }

    public function test_long_sub_and_dub_titles_do_not_collide(): void
    {
        $base = 'Tsuihou sareta Tensei Juukishi wa Game Chishiki de Musou suru เกิดใหม่เป็นอัศวินเกราะหนักผู้ถูกขับไล่ ';
        [$subTitle, $subDesc] = $this->seoFor($base.'ซับไทย');
        [$dubTitle, $dubDesc] = $this->seoFor($base.'พากย์ไทย');

        $this->assertNotSame($subTitle, $dubTitle, '<title> must distinguish sub from dub');
        $this->assertNotSame($subDesc, $dubDesc, 'meta description must distinguish sub from dub');

        // The variant is the highest-volume keyword set; truncation must keep it.
        $this->assertStringContainsString('ซับไทย', $subTitle);
        $this->assertStringContainsString('พากย์ไทย', $dubTitle);
    }

    public function test_meta_description_decodes_entities_from_the_imported_synopsis(): void
    {
        [, $desc] = $this->seoFor('Lord of Mysteries ราชันเร้นลับ ซับไทย');

        // The synopsis holds "&nbsp;", which was escaped twice on the way out
        // and reached the SERP snippet as the literal text "&amp;nbsp;".
        $this->assertStringNotContainsString('nbsp', $desc);
        $this->assertStringNotContainsString('&amp;amp;', $desc);
        $this->assertStringNotContainsString('<p>', $desc);
    }

    public function test_title_tag_reads_watch_name_dash_brand_and_og_title_stays_bare(): void
    {
        $id = DB::table('yu_anime_catagory')->insertGetId([
            'cat_title' => 'Spy x Family สปาย x แฟมิลี ซับไทย', 'cat_type' => 1, 'cat_update' => now(),
        ]);

        $html = $this->get("/anime/{$id}")->getContent();
        preg_match('#<title>(.*?)</title>#s', $html, $t);
        preg_match('#<meta property="og:title" content="(.*?)"#s', $html, $og);

        $brand = config('app.name');
        $this->assertSame("ดูอนิเมะ Spy x Family สปาย x แฟมิลี ซับไทย - {$brand}", $t[1] ?? '');
        $this->assertSame('Spy x Family สปาย x แฟมิลี ซับไทย', $og[1] ?? '');
    }

    public function test_long_title_keeps_the_variant_ahead_of_the_brand(): void
    {
        $base = 'Tsuihou sareta Tensei Juukishi wa Game Chishiki de Musou suru เกิดใหม่เป็นอัศวินเกราะหนักผู้ถูกขับไล่ ';
        [$title] = $this->seoFor($base.'พากย์ไทย');

        // The brand is appended after the middle cut, so the trimmed name
        // still ends in the variant rather than the brand eating the tail.
        $this->assertStringEndsWith('พากย์ไทย - '.config('app.name'), $title);
        $this->assertStringStartsWith('ดูอนิเมะ ', $title);
    }

    public function test_removed_myanimelist_details_are_not_rendered(): void
    {
        $mk = fn (array $row): int => DB::table('yu_anime_catagory')->insertGetId($row + [
            'cat_type' => 1, 'cat_update' => now(),
        ]);
        $id = $mk([
            'cat_title' => 'Kept Title',
            'cat_desc' => '<p>Kept synopsis.</p>',
            'anime_type' => 'TV',
            'anime_status' => 'Finished Airing',
            'episodes' => 24,
            'title_english' => 'Gone English',
            'title_japanese' => 'Gone Japanese',
            'title_synonyms' => 'Gone Synonym',
            'aired_from' => '2001-02-03',
            'aired_to' => '2001-04-05',
            'premiered_season' => 'GoneSeason',
            'premiered_year' => 2001,
            'broadcast' => 'Gone Broadcast',
            'source' => 'Gone Source',
            'duration' => 'Gone Duration',
            'rating' => 'Gone Rating',
            'opening_themes' => json_encode(['Gone Opening']),
            'ending_themes' => json_encode(['Gone Ending']),
        ]);
        $related = $mk(['cat_title' => 'Gone Relation']);
        DB::table('anime_relations')->insert(['anime_id' => $id, 'related_anime_id' => $related, 'relation_type' => 'Sequel']);
        $studio = DB::table('studios')->insertGetId(['name' => 'Gone Studio']);
        DB::table('anime_studio')->insert(['anime_id' => $id, 'studio_id' => $studio, 'role' => 'studio']);

        $response = $this->get('/anime/'.$id)->assertOk();

        foreach (['Kept Title', 'Kept synopsis.', 'TV', 'Finished Airing', '24 EP', '"numberOfEpisodes":24'] as $kept) {
            $response->assertSee($kept, false);
        }
        foreach (['Gone', '2001', 'alternateName', 'productionCompany', 'startDate', 'endDate', 'หมวดหมู่</dt>'] as $gone) {
            $response->assertDontSee($gone, false);
        }
    }
}
