<?php

namespace Tests\Unit;

use App\Support\Img;
use PHPUnit\Framework\TestCase;

class ImgTest extends TestCase
{
    public function test_origin_url_passes_through_unchanged(): void
    {
        $u = 'https://img-cdn.shirokami.me/images/2024/a.md.png';
        $this->assertSame($u, Img::url($u, ['width' => 480, 'format' => 'webp']));
    }

    public function test_foreign_url_passes_through_unchanged(): void
    {
        $u = 'https://cdn.myanimelist.net/images/a.jpg';
        $this->assertSame($u, Img::url($u, ['width' => 360]));
    }

    public function test_legacy_proxy_url_maps_back_to_origin(): void
    {
        $this->assertSame(
            'https://img-cdn.shirokami.me/images/2024/a.png',
            Img::url('https://img-cdn-proxy.shirokami.me/images/2024/a.png?width=480&quality=80')
        );
    }

    public function test_null_and_empty_pass_through(): void
    {
        $this->assertNull(Img::url(null));
        $this->assertSame('', Img::url(''));
    }

    public function test_nothing_is_proxied(): void
    {
        $this->assertFalse(Img::isProxied('https://img-cdn.shirokami.me/a.png'));
    }

    public function test_srcset_is_always_null(): void
    {
        $this->assertNull(Img::srcset('https://img-cdn.shirokami.me/x.jpg', Img::POSTER_WIDTHS));
        $this->assertNull(Img::srcset(null, Img::POSTER_WIDTHS));
    }
}
