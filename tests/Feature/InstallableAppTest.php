<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The admin panel can be installed on a phone's home screen. */
class InstallableAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_public_and_complete(): void
    {
        $this->seed(DatabaseSeeder::class);

        $res = $this->get('/manifest.webmanifest')->assertOk();
        $this->assertStringContainsString('application/manifest+json', $res->headers->get('Content-Type'));

        $m = $res->json();
        $this->assertSame('standalone', $m['display']);
        $this->assertNotEmpty($m['name']);
        $this->assertNotEmpty($m['short_name']);
        $sizes = collect($m['icons'])->map(fn ($i) => $i['sizes'].'/'.$i['purpose']);
        $this->assertTrue($sizes->contains('192x192/any') && $sizes->contains('512x512/any') && $sizes->contains('512x512/maskable'));
        foreach ($m['icons'] as $icon) {
            $this->assertFileExists(public_path(parse_url($icon['src'], PHP_URL_PATH)));
        }
    }

    public function test_pages_link_the_manifest_and_service_worker_files_exist(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('login'))->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('serviceWorker', false);
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }

    public function test_head_has_favicons_share_preview_and_stays_out_of_search(): void
    {
        $this->seed(DatabaseSeeder::class);

        $res = $this->get(route('login'))->assertOk();
        $res->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        foreach (['favicon-16.png', 'favicon-32.png', 'og-image.jpg', 'mstile-150.png'] as $f) {
            $res->assertSee('images/app/'.$f, false);
            $this->assertFileExists(public_path('images/app/'.$f));
        }
        $res->assertSee('property="og:title"', false)
            ->assertSee('name="description"', false)
            ->assertSee('<html lang="en"', false)
            ->assertDontSee('X-UA-Compatible', false);
        $this->assertStringContainsString('Disallow: /', file_get_contents(public_path('robots.txt')));
    }
}
