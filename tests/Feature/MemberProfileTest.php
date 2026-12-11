<?php

namespace Tests\Feature;

use App\Models\Bacenta;
use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Ministry;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberProfileTest extends TestCase
{
    use RefreshDatabase;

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
        Carbon::setTestNow('2026-12-11 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_profile_renders_real_details_and_an_honest_empty_attendance_state(): void
    {
        $member = $this->member($this->group('central'));
        $this->actingAs(User::factory()->create())->get(route('member.details', $member))
            ->assertOk()->assertSee('Grace')->assertSee('central')->assertSee('Every gathering matters.')
            ->assertSee('No reports yet this month')->assertSee('Not recorded')->assertSee('mp-hero')
            ->assertSee('name="ministry"', false)->assertDontSee('john-doe')->assertDontSee('Deer Stage');
    }

    public function test_profile_attendance_excludes_future_reports_and_shows_recent_service_statuses(): void
    {
        $group = $this->group('central');
        $member = $this->member($group);
        $service = Service::create(['name' => 'Sunday Service']);
        foreach (['2026-12-06' => [$member->id], '2026-12-09' => [], '2026-12-20' => []] as $date => $ids) {
            MembershipAttendance::create(['bacenta_id' => $group->id, 'service_id' => $service->id, 'service_date' => $date, 'member_count' => count($ids), 'user_ids' => $ids]);
        }
        $this->actingAs(User::factory()->create())->get(route('member.details', $member))
            ->assertOk()->assertSee('50%')->assertSee('1 of 2 reported services')->assertSee('Present')->assertSee('Absent')
            ->assertSee('Sunday Service')->assertDontSee('20 Dec 2026');
    }

    public function test_admin_edit_saves_sonta_and_false_milestones_and_returns_to_profile(): void
    {
        $member = $this->member($this->group('central'));
        $ministry = Ministry::create(['name' => 'Choir', 'status' => true]);
        $data = $this->details($member) + ['ministry' => $ministry->id, 'baptized' => '1', 'nbs_certified' => '0', 'speaks_in_tongues' => '0'];
        $this->actingAs(User::factory()->create())->put(route('member.update', $member), $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('member.details', $member));
        $this->assertDatabaseHas('members', ['id' => $member->id, 'ministry' => $ministry->id, 'baptized' => 1, 'nbs_certified' => 0]);
        $data['ministry'] = '';
        $this->put(route('member.update', $member), $data)->assertSessionHasNoErrors();
        $this->assertNull($member->fresh()->ministry);
    }

    public function test_duplicate_phone_is_validated_and_failed_edits_keep_entered_details(): void
    {
        $group = $this->group('central');
        $member = $this->member($group);
        $other = $this->member($group, '+255700222222');
        $data = array_replace($this->details($member), ['first_name' => 'Changed name', 'phone' => $other->phone]);
        $this->actingAs(User::factory()->create())->from(route('member.details', $member))->put(route('member.update', $member), $data)
            ->assertSessionHasErrors('phone');
        $this->get(route('member.details', $member))->assertOk()->assertSee('value="Changed name"', false)
            ->assertSee('id="edit-member"  open', false);
        $this->assertSame('Grace', $member->fresh()->first_name);
    }

    public function test_bacenta_can_only_edit_its_own_members_and_cannot_reassign_them(): void
    {
        $mine = $this->group('mine');
        $other = $this->group('other');
        $member = $this->member($mine);
        $outsider = $this->member($other, '+255700222222');
        $this->actingAs($mine, 'bacenta')->get(route('members.detail', $member))->assertOk()
            ->assertSee('mp-hero')->assertDontSee('<select id="bacenta_id"', false);
        $this->get(route('members.detail', $outsider))->assertForbidden();
        $this->put(route('members.update', $outsider), $this->details($outsider))->assertNotFound();
        $this->put(route('members.update', $member), array_replace($this->details($member), ['bacenta_id' => $other->id]))
            ->assertSessionHasNoErrors()->assertRedirect(route('members.detail', $member));
        $this->assertSame($mine->id, $member->fresh()->bacenta_id);
    }

    public function test_photo_upload_requires_a_valid_image_and_preserves_the_previous_photo_on_failure(): void
    {
        $member = $this->member($this->group('central'));
        $this->actingAs(User::factory()->create())->from(route('member.details', $member))
            ->post(route('member.image'), ['member_id' => $member->id, 'profile_picture' => UploadedFile::fake()->create('bad.txt', 5)])
            ->assertSessionHasErrorsIn('photo', 'profile_picture');
        $this->assertNull($member->fresh()->profile_picture);
        $this->get(route('member.details', $member))->assertOk()->assertSee('data-open-on-load');
    }

    public function test_photo_upload_uses_public_storage_and_blocks_other_bacenta_members(): void
    {
        $mine = $this->group('mine');
        $member = $this->member($mine);
        $other = $this->member($this->group('other'), '+255700222222');
        $uploadRoot = sys_get_temp_dir().'/firstlove-profile-test-'.bin2hex(random_bytes(6));
        File::makeDirectory($uploadRoot.'/profile_pictures', 0755, true);
        $this->app->usePublicPath($uploadRoot);
        try {
            $this->actingAs($mine, 'bacenta')->post(route('members.image'), ['member_id' => $other->id, 'profile_picture' => UploadedFile::fake()->image('photo.png')])->assertNotFound();
            $this->post(route('members.image'), ['member_id' => $member->id, 'profile_picture' => UploadedFile::fake()->image('photo.png')])
                ->assertSessionHasNoErrors()->assertRedirect(route('members.detail', $member));
            $path = $member->fresh()->profile_picture;
            $this->assertStringStartsWith('profile_pictures/', $path);
            $this->assertFileExists($uploadRoot.'/'.$path);
            $this->assertNull($other->fresh()->profile_picture);
        } finally {
            File::deleteDirectory($uploadRoot);
        }
    }

    private function group(string $name): Bacenta
    {
        return Bacenta::forceCreate(['bacenta_name' => $name, 'username' => $name, 'password' => Hash::make('test-password'), 'location' => 'Arusha', 'is_active' => true]);
    }

    private function member(Bacenta $group, string $phone = '+255700111111'): Member
    {
        return Member::create(['first_name' => 'Grace', 'last_name' => 'Mollel', 'phone' => $phone, 'bacenta_id' => $group->id]);
    }

    private function details(Member $member): array
    {
        return ['first_name' => $member->first_name, 'last_name' => $member->last_name, 'phone' => $member->phone, 'bacenta_id' => $member->bacenta_id];
    }
}
