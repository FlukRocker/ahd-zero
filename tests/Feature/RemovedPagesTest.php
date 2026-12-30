<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The studio, voice actor and staff pages are gone for good. */
class RemovedPagesTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
    }

    /** @return list<array{string}> */
    public static function removedUrls(): array
    {
        return [
            ['/studios'], ['/voice-actors'], ['/staff'], ['/studio/12'], ['/voice-actor/12'],
            ['/studios?page=2'], ['/studio/abc'], ['/voice-actor/abc'],
        ];
    }

    #[DataProvider('removedUrls')]
    public function test_old_urls_answer_410_with_a_full_noindex_page(string $url): void
    {
        $response = $this->get($url)->assertStatus(410);

        $response->assertSee('หน้านี้ถูกลบแล้ว', false);
        $response->assertSee('noindex,follow', false);
        $response->assertSee('</footer>', false);
        $this->assertNoRemovedLinks((string) $response->getContent());
    }

    public function test_site_chrome_sitemap_and_llms_do_not_point_at_them(): void
    {
        foreach (['/', '/category/1', '/sitemap-pages.xml', '/llms.txt'] as $url) {
            $this->assertNoRemovedLinks((string) $this->get($url)->assertOk()->getContent());
        }
    }

    private function assertNoRemovedLinks(string $body): void
    {
        // canonical/og:url name the visited URL itself, so look at links only:
        // href="/x", <loc>…/x and llms.txt's (…/x).
        $this->assertDoesNotMatchRegularExpression(
            '~(?:<a [^>]*href="|<loc>|\\()(?:https?://[^/"<)]+)?/(?:studios?|voice-actors?|staff)\b~',
            $body,
        );
    }
}
