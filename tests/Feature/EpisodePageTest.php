<?php

namespace Tests\Feature;

use App\Models\EpisodePlayerUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EpisodePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
    }

    private function seedAnimeWithEpisodes(): array
    {
        $animeId = DB::table('yu_anime_catagory')->insertGetId([
            'cat_title' => 'Player Anime',
            'cat_desc' => '<p>Synopsis.</p>',
            'cat_type' => 1,
            'cat_update' => now(),
        ]);
        $ep1 = DB::table('yu_anime_list')->insertGetId([
            'catagory_id' => $animeId, 'list_title' => 'ตอนที่ 1',
            'uuid' => 'uuid-1', 'list_url' => 'https://example.com/watch/one', 'adddate' => now(),
        ]);
        $ep2 = DB::table('yu_anime_list')->insertGetId([
            'catagory_id' => $animeId, 'list_title' => 'ตอนที่ 2',
            'uuid' => 'uuid-2', 'list_url' => 'https://example.com/watch/two', 'adddate' => now(),
        ]);

        return [$animeId, $ep1, $ep2];
    }

    public function test_episode_page_renders_player_and_sidebar_and_schema(): void
    {
        [$animeId, $ep1, $ep2] = $this->seedAnimeWithEpisodes();

        $response = $this->get("/anime/{$animeId}/episode/{$ep1}");

        $response->assertOk();
        $response->assertViewIs('episode');
        $response->assertSee('Player Anime', false);
        $response->assertSee('ตอนที่ 1', false);
        // Player iframe with the mode toggle (Alpine).
        $response->assertSee('<iframe', false);
        $response->assertSee('ตัวเล่นหลัก', false);
        $response->assertSee('ตัวเล่นสำรอง', false);
        // Sidebar lists episode 2, and next link points to it.
        $response->assertSee("/anime/{$animeId}/episode/{$ep2}", false);
        // VideoObject + breadcrumb JSON-LD, no Inertia shell.
        $response->assertSee('VideoObject', false);
        $response->assertSee('BreadcrumbList', false);
        $response->assertDontSee('id="app" data-page', false);
    }

    public function test_player_iframe_grants_fullscreen_to_any_origin(): void
    {
        // The ads wrapper URL redirects to another host. A bare feature name
        // in `allow` defaults to the src origin only, so fullscreen (and
        // autoplay) were blocked in the page the redirect actually loads.
        [$animeId, $ep1] = $this->seedAnimeWithEpisodes();

        $response = $this->get("/anime/{$animeId}/episode/{$ep1}");

        $response->assertSee('fullscreen *', false);
        $response->assertSee('autoplay *', false);
    }

    public function test_the_page_frames_the_player_itself_until_the_viewer_presses_play(): void
    {
        // Google renders the page but never presses play. Whatever it ends up
        // with must be one iframe pointing at the player the VideoObject names,
        // not the ads wrapper, which frames the player only after its pre-roll.
        [$animeId, $ep1] = $this->seedAnimeWithEpisodes();

        $html = (string) $this->get("/anime/{$animeId}/episode/{$ep1}")->getContent();

        $this->assertSame(1, substr_count($html, '<iframe'), 'one player frame, no second ads frame');
        $this->assertSame(1, preg_match('/<iframe\b[^>]*?\ssrc="([^"]+)"/', $html, $src));
        $this->assertSame(1, preg_match('/"embedUrl":\s*"([^"]+)"/', $html, $embed));
        $this->assertSame(str_replace('\/', '/', $embed[1]), html_entity_decode($src[1]));

        // The ads wrapper is only reached through the cover's play button,
        // and it starts the pre-roll itself so that press is the only one.
        $this->assertSame(1, preg_match('/:src="mode === \'ads\' && started \? \'([^\']+)\'/', $html, $ads));
        $adsUrl = (string) json_decode('"'.$ads[1].'"'); // @js escapes / and &
        $this->assertStringContainsString('/player/embed.php?link=', $adsUrl);
        $this->assertStringEndsWith('&autostart=1', $adsUrl);
        $this->assertStringContainsString('data-player-cover', $html);
        $this->assertStringContainsString('@click="started = true"', $html);
    }

    public function test_missing_episode_returns_404(): void
    {
        [$animeId] = $this->seedAnimeWithEpisodes();
        $this->get("/anime/{$animeId}/episode/99999")->assertStatus(404);
    }

    public function test_persisted_player_url_is_used_without_calling_akuma_stream(): void
    {
        [$animeId, $ep1] = $this->seedAnimeWithEpisodes();
        EpisodePlayerUrl::create([
            'list_id' => $ep1,
            'watch_url' => 'https://app.akuma-stream.com/watch/persisted-uuid',
            'resolved_at' => now(),
        ]);
        // Any outbound call would be a regression: the row is the whole point.
        Http::preventStrayRequests();

        $response = $this->get("/anime/{$animeId}/episode/{$ep1}");

        $response->assertOk();
        $response->assertSee('src="https://app.akuma-stream.com/watch/persisted-uuid"', false);
        $response->assertSee('VideoObject', false);
        $response->assertSee('index,follow', false);
    }

    public function test_episode_without_a_player_is_noindexed_and_drops_the_video_schema(): void
    {
        [$animeId] = $this->seedAnimeWithEpisodes();
        // A Drive link is the case that has to go through akuma-stream; a plain
        // URL would be passed straight to the iframe and always "have" a player.
        $ep = DB::table('yu_anime_list')->insertGetId([
            'catagory_id' => $animeId,
            'list_title' => 'ตอนที่ 3',
            'uuid' => 'uuid-3',
            'list_url' => 'https://drive.google.com/file/d/abc123/view',
            'adddate' => now(),
        ]);
        // No persisted row, and the API answers "nothing ready".
        Http::fake(['*' => Http::response(['status' => 'processing'], 200)]);

        $response = $this->get("/anime/{$animeId}/episode/{$ep}");

        $response->assertOk();
        $response->assertSee('noindex,follow', false);
        $response->assertDontSee('VideoObject', false);
        $response->assertDontSee('<iframe', false);
        // Still crawlable onward to the series and sibling episodes.
        $response->assertSee('BreadcrumbList', false);
    }

    public function test_a_stored_url_on_the_retired_host_is_served_on_the_configured_one(): void
    {
        // ~48k prod rows were written while akuma-stream answered on
        // control.akuma-stream.com, which no longer resolves at all. The uuid
        // is still good, so the page must serve it on the configured host
        // rather than hand the iframe a dead domain.
        config(['services.akuma_stream.url' => 'https://app.akuma-stream.com']);
        [$animeId, $ep1] = $this->seedAnimeWithEpisodes();

        EpisodePlayerUrl::query()->create([
            'list_id' => $ep1,
            'watch_url' => 'https://control.akuma-stream.com/watch/e7d4c0d8-179e-4f60-a797-e5aa61db1882',
            'resolved_at' => now(),
            'attempts' => 1,
        ]);

        $response = $this->get("/anime/{$animeId}/episode/{$ep1}");

        $response->assertOk();
        $response->assertSee('https://app.akuma-stream.com/watch/e7d4c0d8-179e-4f60-a797-e5aa61db1882', false);
        $response->assertDontSee('control.akuma-stream.com', false);
    }

    public function test_junk_in_a_stored_url_never_reaches_the_iframe(): void
    {
        // Rows written before PlayerService rejected non-URLs still hold the
        // episode title or a dash; as an iframe src that resolves against this
        // page and loads whatever that path answers.
        [$animeId, $ep1] = $this->seedAnimeWithEpisodes();
        Http::fake(['*' => Http::response(['error' => 'not found'], 404)]);

        EpisodePlayerUrl::query()->create([
            'list_id' => $ep1,
            'watch_url' => '-',
            'resolved_at' => now(),
            'attempts' => 1,
        ]);

        $response = $this->get("/anime/{$animeId}/episode/{$ep1}");

        $response->assertOk();
        // Dropped, so the page fell through to the episode's own URL instead
        // of making the junk an iframe src relative to this page.
        $response->assertDontSee('src="-"', false);
        $response->assertSee('src="https://example.com/watch/one"', false);
    }

    public function test_the_page_shows_the_episodes_own_synopsis_over_the_series(): void
    {
        [$animeId, $ep1] = $this->seedAnimeWithEpisodes();
        DB::table('yu_anime_list')->where('list_id', $ep1)
            ->update(['list_desc' => '<p>Episode one&nbsp;plot.</p>']);

        $response = $this->get("/anime/{$animeId}/episode/{$ep1}");

        $response->assertOk();
        $response->assertSee('<p>Episode one&nbsp;plot.</p>', false);
        $response->assertDontSee('Synopsis.', false);
        // Plain text, entities decoded, so the JSON-LD carries no "&nbsp;".
        $this->assertSame("Episode one\u{00A0}plot.", $this->videoObjectOf($response->getContent())['description'] ?? null);
    }

    public function test_an_episode_with_a_blank_synopsis_falls_back_to_the_series(): void
    {
        [$animeId, $ep1] = $this->seedAnimeWithEpisodes();
        DB::table('yu_anime_list')->where('list_id', $ep1)
            ->update(['list_desc' => "<p>&nbsp;</p>\n"]);

        $response = $this->get("/anime/{$animeId}/episode/{$ep1}");

        $response->assertOk();
        $response->assertSee('<p>Synopsis.</p>', false);
        $this->assertSame('Synopsis.', $this->videoObjectOf($response->getContent())['description'] ?? null);
    }

    /** The page's VideoObject JSON-LD, decoded. */
    private function videoObjectOf(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            if (($data['@type'] ?? null) === 'VideoObject') {
                return $data;
            }
        }
        $this->fail('No VideoObject JSON-LD on the page.');
    }
}
