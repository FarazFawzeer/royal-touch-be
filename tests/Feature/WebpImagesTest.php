<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\User;
use App\Services\ImageOptimizer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Every picture upload gets a smaller WebP copy with the same name, used for display. */
class WebpImagesTest extends TestCase
{
    use RefreshDatabase;

    private function photo(string $name, int $w, int $h, string $type = 'jpg'): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        // Some detail so the file has a realistic size.
        for ($i = 0; $i < 400; $i++) {
            imagefilledellipse($img, random_int(0, $w), random_int(0, $h), random_int(20, 200), random_int(20, 200), imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
        $tmp = tempnam(sys_get_temp_dir(), 'rt');
        $type === 'png' ? imagepng($img, $tmp) : imagejpeg($img, $tmp, 92);

        return new UploadedFile($tmp, $name, null, null, true);
    }

    public function test_upload_makes_a_smaller_webp_copy_with_the_same_name(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('type', 'Super Admin')->first());

        $this->post(route('admin.brands.store'), ['name' => 'Webp Brand', 'is_active' => 1, 'logo' => $this->photo('big.jpg', 3000, 2000)])
            ->assertSessionHasNoErrors();

        $brand = Brand::where('name', 'Webp Brand')->firstOrFail();
        $original = public_path($brand->logo);
        $webp = ImageOptimizer::webpPath($original);

        $this->assertFileExists($original);
        $this->assertFileExists($webp);
        $this->assertSame(pathinfo($original, PATHINFO_FILENAME), pathinfo($webp, PATHINFO_FILENAME));
        $this->assertLessThan(filesize($original), filesize($webp));
        [$w, $h] = getimagesize($webp);
        $this->assertSame(ImageOptimizer::MAX_SIDE, max($w, $h));
        $this->assertSame(1067, $h); // shape kept: 3000x2000 -> 1600x1067

        // Shown as WebP in the admin, offered as WebP to the website.
        $this->assertStringEndsWith('.webp', image_url($brand->logo));
        $brand->products()->create(['name' => 'X', 'slug' => 'x', 'variant_label' => 'Size', 'is_active' => true, 'show_on_website' => true])
            ->variants()->create(['name' => 'Std', 'sku' => 'X1', 'retail_price' => 100, 'cost_price' => 50, 'stock_qty' => 5, 'is_active' => true]);
        $api = collect($this->getJson('/api/brands')->json())->firstWhere('name', 'Webp Brand');
        $this->assertStringEndsWith('.webp', $api['logo_webp']);
        $this->assertStringEndsWith('.jpg', $api['logo']);

        // Deleting the brand removes both files.
        \DB::table('product_variants')->delete();
        \DB::table('products')->where('brand_id', $brand->id)->delete();
        $this->delete(route('admin.brands.destroy', $brand));
        $this->assertFileDoesNotExist($original);
        $this->assertFileDoesNotExist($webp);
    }

    public function test_png_transparency_is_kept_and_small_images_are_not_enlarged(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rt').'.png';
        $img = imagecreatetruecolor(300, 200);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagepng($img, $tmp);

        $webp = app(ImageOptimizer::class)->makeWebp($tmp);
        $this->assertNotNull($webp);
        [$w, $h] = getimagesize($webp);
        $this->assertSame([300, 200], [$w, $h]);
        $out = imagecreatefromwebp($webp);
        $this->assertSame(127, (imagecolorat($out, 10, 10) >> 24) & 0x7F); // still see-through
        @unlink($tmp);
        @unlink($webp);
    }

    public function test_command_converts_older_uploads(): void
    {
        $dir = public_path('uploads/test-webp');
        @mkdir($dir, 0777, true);
        imagejpeg(imagecreatetruecolor(800, 600), $dir.'/old.jpg');

        $this->artisan('images:webp')->assertSuccessful();
        $this->assertFileExists($dir.'/old.webp');

        @unlink($dir.'/old.jpg');
        @unlink($dir.'/old.webp');
        @rmdir($dir);
    }
}
