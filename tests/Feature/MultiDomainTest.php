<?php

namespace Tests\Feature;

use App\Rules\NoExternalLinks;
use App\Support\AppUrls;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** One app, several domains in APP_URL: no domain may emit another's URLs. */
class MultiDomainTest extends TestCase
{
    use RefreshDatabase;

    private const A = 'https://ahdzero.com';

    private const B = 'https://ahdzeroo.com';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
        config(['app.urls' => [self::A, self::B], 'app.url' => self::A]);
    }

    public function test_app_url_list_is_parsed(): void
    {
        $this->assertSame([self::A, self::B], AppUrls::parse(' https://ahdzero.com/, https://ahdzeroo.com ,'));
        $this->assertSame([self::A], AppUrls::parse(self::A));
        $this->assertSame(['http://localhost'], AppUrls::parse(null));
    }

    /** @return array<string, array{string}> */
    public static function urlPages(): array
    {
        return [
            'sitemap index' => ['/sitemap.xml'],
            'sitemap pages' => ['/sitemap-pages.xml'],
            'robots' => ['/robots.txt'],
            'llms' => ['/llms.txt'],
        ];
    }

    #[DataProvider('urlPages')]
    public function test_each_domain_gets_its_own_urls(string $path): void
    {
        // A first, so a cache shared between domains would leak into B.
        foreach ([[self::A, self::B], [self::B, self::A], [self::A, self::B]] as [$own, $other]) {
            $this->get($own.$path)->assertOk()->assertSee($own, false)->assertDontSee($other, false);
        }
    }

    #[DataProvider('listPages')]
    public function test_page_links_canonical_and_schema_stay_on_the_visited_domain(string $path): void
    {
        for ($i = 0; $i < 60; $i++) {
            DB::table('yu_anime_catagory')->insert(['cat_title' => "Anime {$i}", 'cat_type' => 1, 'cat_update' => now()]);
            DB::table('studios')->insert(['name' => "Studio {$i}", 'mal_id' => $i + 1]);
        }

        foreach ([[self::A, self::B], [self::B, self::A]] as [$own, $other]) {
            $response = $this->get($own.$path)->assertOk();
            $html = str_replace('\/', '/', (string) $response->getContent());

            $this->assertStringContainsString('page=2', $html);
            $this->assertStringContainsString('<link rel="canonical" href="'.$own, $html);
            $this->assertStringNotContainsString($other, $html);
        }
    }

    /** @return array<string, array{string}> */
    public static function listPages(): array
    {
        return ['home' => ['/'], 'category' => ['/category/1'], 'studios' => ['/studios']];
    }

    public function test_an_unknown_host_gets_the_primary_domain(): void
    {
        $this->get(self::B.'/robots.txt')->assertOk();
        $this->get('https://evil.example/robots.txt')
            ->assertSee('Sitemap: '.self::A.'/sitemap.xml', false)
            ->assertDontSee('evil.example', false);
    }

    public function test_a_single_app_url_is_used_for_every_host(): void
    {
        config(['app.urls' => [self::A], 'app.url' => self::A]);

        $this->get(self::B.'/robots.txt')->assertSee('Sitemap: '.self::A.'/sitemap.xml', false);
    }

    public function test_links_to_every_own_domain_are_allowed_in_comments(): void
    {
        $passes = fn (string $text): bool => Validator::make(['c' => $text], ['c' => new NoExternalLinks])->passes();

        $this->assertTrue($passes('ดู '.self::A.'/anime/1'));
        $this->assertTrue($passes('ดู '.self::B.'/anime/1'));
        $this->assertFalse($passes('https://spammy.tld/'));
    }
}
