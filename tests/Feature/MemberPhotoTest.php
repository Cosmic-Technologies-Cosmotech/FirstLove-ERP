<?php

namespace Tests\Feature;

use App\Models\Bacenta;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MemberPhotoTest extends TestCase
{
    use RefreshDatabase;

    private string $uploadRoot;
    private Bacenta $bacenta;
    private Member $member;

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('app.key', str_repeat('a', 32));
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->uploadRoot = sys_get_temp_dir().'/firstlove-photo-validation-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->uploadRoot.'/profile_pictures', 0755, true);
        $this->app->usePublicPath($this->uploadRoot);
        $this->bacenta = Bacenta::forceCreate(['bacenta_name' => 'Central', 'username' => 'central', 'password' => 'unused', 'location' => 'Arusha', 'is_active' => true]);
        $this->member = Member::create(['first_name' => 'Grace', 'last_name' => 'Mollel', 'phone' => '+255700100000', 'bacenta_id' => $this->bacenta->id, 'profile_picture' => 'profile_pictures/previous.png']);
        $original = UploadedFile::fake()->image('previous.png');
        File::put($this->uploadRoot.'/profile_pictures/previous.png', $original->getContent());
        $this->actingAs(User::factory()->create(), 'web');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->uploadRoot);
        parent::tearDown();
    }

    public function test_admin_and_bacenta_receive_specific_errors_without_losing_existing_photo(): void
    {
        foreach (['member.image', 'members.image'] as $route) {
            if ($route === 'members.image') $this->actingAs($this->bacenta, 'bacenta');
            $valid = UploadedFile::fake()->image('source.png', 120, 200)->getContent();
            $files = [
                [UploadedFile::fake()->image('large.png')->size(2049), 'This photo exceeds 2 MB.'],
                [UploadedFile::fake()->image('wide.png', 4097, 1), 'This photo is too large in dimensions.'],
                [UploadedFile::fake()->image('animated.gif'), 'This file is not a supported JPG or PNG photo.'],
                [$this->uploadWithContent('renamed.jpg', 'This is not an image'), 'This file is not a supported JPG or PNG photo.'],
                [$this->uploadWithContent('broken.png', substr($valid, 0, 33)), 'This photo is damaged or unreadable.'],
            ];
            foreach ($files as [$file, $message]) {
                $response = $this->post(route($route), ['member_id' => $this->member->id, 'profile_picture' => $file]);
                $response->assertSessionHasErrorsIn('photo', 'profile_picture');
                $this->assertStringStartsWith($message, session('errors')->getBag('photo')->first('profile_picture'));
                $this->assertSame('profile_pictures/previous.png', $this->member->fresh()->profile_picture);
                $this->assertCount(1, File::files($this->uploadRoot.'/profile_pictures'));
            }
        }
    }

    public function test_valid_portrait_and_landscape_photos_are_saved_with_safe_unique_names(): void
    {
        foreach (['member.image' => ['portrait.JPG', 80, 160], 'members.image' => ['landscape.png', 160, 80]] as $route => [$filename, $width, $height]) {
            if ($route === 'members.image') $this->actingAs($this->bacenta, 'bacenta');
            $photo = UploadedFile::fake()->image(strtolower($filename), $width, $height);
            $this->post(route($route), ['member_id' => $this->member->id, 'profile_picture' => $photo])->assertSessionHasNoErrors();
            $path = $this->member->fresh()->profile_picture;
            $this->assertMatchesRegularExpression('~^profile_pictures/[a-zA-Z0-9]{40}\.(jpg|png)$~', $path);
            $this->assertFileExists($this->uploadRoot.'/'.$path);
            $size = getimagesize($this->uploadRoot.'/'.$path);
            $this->assertSame([$width, $height], array_slice($size, 0, 2));
        }
    }

    public function test_creation_and_details_updates_enforce_the_same_photo_rules_for_both_roles(): void
    {
        foreach ([['member.store', 'member.update'], ['members.store', 'members.update']] as $index => [$store, $update]) {
            if ($index === 1) $this->actingAs($this->bacenta, 'bacenta');
            $data = ['first_name' => 'New', 'last_name' => 'Member', 'bacenta_id' => $this->bacenta->id, 'phone' => '+25570010000'.($index + 1)];
            $this->post(route($store), $data + ['profile_picture' => UploadedFile::fake()->image('bad.gif')])->assertSessionHasErrors('profile_picture');
            $this->assertDatabaseCount('members', 1);
            $this->put(route($update, $this->member), $data + ['profile_picture' => UploadedFile::fake()->image('huge.png')->size(2049)])->assertSessionHasErrors('profile_picture');
            $this->assertSame('Grace', $this->member->fresh()->first_name);
            $this->assertSame('profile_pictures/previous.png', $this->member->fresh()->profile_picture);
        }
    }

    public function test_member_creation_uses_safe_filenames_and_accepts_optional_photos(): void
    {
        foreach (['member.store', 'members.store'] as $index => $route) {
            if ($index === 1) $this->actingAs($this->bacenta, 'bacenta');
            $data = ['first_name' => 'New', 'last_name' => 'Member', 'bacenta_id' => $this->bacenta->id, 'phone' => '+25570020000'.$index];
            $this->post(route($route), $data + ['profile_picture' => UploadedFile::fake()->image('photo with spaces.png')])->assertSessionHasNoErrors();
            $member = Member::where('phone', $data['phone'])->firstOrFail();
            $this->assertMatchesRegularExpression('~^profile_pictures/[a-zA-Z0-9]{40}\.png$~', $member->profile_picture);
            $this->assertFileExists($this->uploadRoot.'/'.$member->profile_picture);
            $data['phone'] .= '9';
            $this->post(route($route), $data)->assertSessionHasNoErrors();
            $this->assertNull(Member::where('phone', $data['phone'])->firstOrFail()->profile_picture);
        }
    }

    public function test_incomplete_upload_has_a_clear_error_and_keeps_the_previous_photo(): void
    {
        $file = new UploadedFile('/missing-upload', 'photo.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);
        $this->post(route('member.image'), ['member_id' => $this->member->id, 'profile_picture' => $file])
            ->assertSessionHasErrorsIn('photo', 'profile_picture');
        $this->assertStringContainsString('server limit', session('errors')->getBag('photo')->first('profile_picture'));
        $this->assertSame('profile_pictures/previous.png', $this->member->fresh()->profile_picture);
    }

    public function test_upload_guidance_and_image_fallback_are_rendered(): void
    {
        $this->get(route('member.details', $this->member))->assertOk()->assertSee('mp-portrait-crop')->assertSee('data-member-photo')
            ->assertSee('member-photo-fallback')->assertSee('JPG/JPEG or PNG only')->assertSee('4096')->assertSee('HEIC/HEIF')->assertSee('accept="image/*"', false);
        $this->get(route('member.create'))->assertOk()->assertSee('JPG/JPEG or PNG only')->assertSee('data-clear-photo');
    }

    public function test_admin_and_bacenta_lists_and_profiles_use_the_same_saved_photo_url(): void
    {
        $photo = 'src="'.asset($this->member->profile_picture).'"';
        foreach ([route('member.index'), route('bacenta.member', $this->bacenta), route('member.details', $this->member)] as $url) {
            $this->get($url)->assertOk()->assertSee($photo, false)->assertSee('data-member-photo');
        }
        $this->actingAs($this->bacenta, 'bacenta');
        foreach ([route('members.index'), route('members.detail', $this->member)] as $url) {
            $this->get($url)->assertOk()->assertSee($photo, false)->assertSee('data-member-photo');
        }
    }
    public function test_storage_failure_does_not_replace_the_existing_photo(): void
    {
        File::makeDirectory($this->uploadRoot.'/blocked');
        File::put($this->uploadRoot.'/blocked/profile_pictures', 'A file blocks the upload directory');
        $this->app->usePublicPath($this->uploadRoot.'/blocked');
        $this->post(route('member.image'), ['member_id' => $this->member->id, 'profile_picture' => UploadedFile::fake()->image('photo.png')])
            ->assertSessionHasErrorsIn('photo', 'profile_picture');
        $this->assertStringContainsString('could not save', session('errors')->getBag('photo')->first('profile_picture'));
        $this->assertSame('profile_pictures/previous.png', $this->member->fresh()->profile_picture);
        $this->assertFileExists($this->uploadRoot.'/profile_pictures/previous.png');
    }

    private function uploadWithContent(string $name, string $content): UploadedFile
    {
        $path = $this->uploadRoot.'/'.bin2hex(random_bytes(6));
        File::put($path, $content);
        return new UploadedFile($path, $name, null, null, true);
    }

}
