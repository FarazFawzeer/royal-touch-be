<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Guards added after the security review. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $this->seed(DatabaseSeeder::class);

        return User::where('type', 'Super Admin')->first();
    }

    private function manager(): User
    {
        return User::create([
            'name' => 'Mia Manager', 'email' => 'mia@example.com', 'password' => 'secret-pass',
            'type' => 'Manager', 'permissions' => ['users', 'orders'], 'is_active' => true,
        ]);
    }

    public function test_upload_with_a_dangerous_name_is_saved_as_an_image(): void
    {
        $this->actingAs($this->owner());
        $before = File::exists(public_path('uploads/brands')) ? File::files(public_path('uploads/brands')) : [];

        // A real PNG, but named so the server would send it as a web page.
        $tmp = tempnam(sys_get_temp_dir(), 'rt');
        imagepng(imagecreatetruecolor(20, 20), $tmp);
        $file = new UploadedFile($tmp, 'page.html', null, null, true);
        $this->post(route('admin.brands.store'), ['name' => 'Test Brand', 'is_active' => 1, 'logo' => $file])->assertSessionHasNoErrors();

        $new = collect(File::files(public_path('uploads/brands')))->diff($before);
        $this->assertNotEmpty($new);
        foreach ($new as $f) {
            $this->assertContains($f->getExtension(), ['png', 'webp']); // the image + its WebP copy, never .html
            File::delete($f->getPathname());
        }
    }

    public function test_svg_uploads_are_refused(): void
    {
        $this->actingAs($this->owner());
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->post(route('admin.brands.store'), ['name' => 'Svg Brand', 'logo' => $svg])->assertSessionHasErrors('logo');
    }

    public function test_manager_cannot_take_over_or_create_an_owner(): void
    {
        $owner = $this->owner();
        $this->actingAs($this->manager());

        $this->get(route('admin.users.edit', $owner))->assertForbidden();
        $this->put(route('admin.users.update', $owner), [
            'name' => 'x', 'email' => 'evil@example.com', 'type' => 'Super Admin', 'is_active' => 1,
        ])->assertForbidden();
        $this->assertNotSame('evil@example.com', $owner->fresh()->email);

        $this->post(route('admin.users.store'), [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
            'type' => 'Super Admin', 'is_active' => 1,
        ])->assertForbidden();

        // Can't hand out areas they don't have (settings).
        $this->post(route('admin.users.store'), [
            'name' => 'Cash', 'email' => 'cash@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
            'type' => 'Cashier', 'permissions' => ['orders', 'settings'], 'is_active' => 1,
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'cash@example.com']);
    }

    public function test_changing_email_needs_current_password(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->post(route('admin.profile.update'), ['name' => $owner->name, 'email' => 'new@example.com'])
            ->assertSessionHasErrors('current_password');
        $this->assertNotSame('new@example.com', $owner->fresh()->email);
    }

    public function test_admin_pages_send_protective_headers(): void
    {
        $this->actingAs($this->owner());
        $res = $this->get(route('root'));
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
