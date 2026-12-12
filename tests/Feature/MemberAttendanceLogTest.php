<?php

namespace Tests\Feature;

use App\Models\Bacenta;
use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAttendanceLogTest extends TestCase
{
    use RefreshDatabase;

    private Bacenta $group;
    private Member $member;
    private Service $sunday;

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
        Carbon::setTestNow('2026-12-12 12:00:00');
        $this->actingAs(User::factory()->create(), 'web');
        $this->group = $this->group('Central');
        $this->member = Member::create(['first_name' => 'Grace', 'last_name' => 'Mollel', 'phone' => '+255700100000', 'bacenta_id' => $this->group->id]);
        $this->sunday = Service::create(['name' => 'Sunday Service', 'sunday_service' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_log_shows_real_present_and_absent_entries_newest_first_without_future_reports(): void
    {
        $this->report('2026-12-06', [$this->member->id]);
        $this->report('2026-12-09', []);
        $this->report('2026-12-13', [$this->member->id]);
        $response = $this->get($this->url())->assertOk()->assertSee('ml-hero')->assertSee('Present')->assertSee('Absent')->assertDontSee('2026-12-13')
            ->assertDontSee('resources/css/main.css')->assertSee(route('member.details', $this->member));
        $summary = $response->viewData('summary');
        $this->assertSame(2, $summary['reported']);
        $this->assertSame(50, $summary['percentage']);
        $this->assertSame('2026-12-06', $summary['lastPresent']['date']);
        $this->assertSame(['2026-12-09', '2026-12-06'], $response->viewData('attendances')->pluck('date')->all());
    }

    public function test_legacy_duplicates_and_double_encoded_ids_count_once_and_match_profile_summary(): void
    {
        $saved = $this->report('2026-12-06', [$this->member->id]);
        $saved->update(['user_ids' => json_encode([(string) $this->member->id])]);
        $this->report('2026-12-06', []);
        $response = $this->get($this->url())->assertOk()->assertSee('Overlapping reports combined');
        $this->assertSame(1, $response->viewData('summary')['reported']);
        $this->assertSame(100, $response->viewData('summary')['percentage']);
        $this->assertSame('present', $response->viewData('attendances')->first()['status']);
        $this->get(route('member.details', $this->member))->assertOk()->assertViewHas('attendanceSummary', fn ($value) => $value['totalServices'] === 1 && $value['attendedServices'] === 1 && $value['percentage'] === 100);
    }

    public function test_unnamed_counts_are_unconfirmed_and_excluded_from_percentage(): void
    {
        $this->report('2026-12-06', [], count: 8);
        $response = $this->get($this->url())->assertOk();
        $this->assertSame(1, $response->viewData('summary')['unconfirmed']);
        $this->assertSame(0, $response->viewData('summary')['absent']);
        $this->assertNull($response->viewData('summary')['percentage']);
        $this->get(route('member.details', $this->member))->assertOk()->assertSee('Awaiting member details')->assertSee('Unconfirmed')->assertDontSee('Deer Stage');
        $this->report('2026-12-09', [$this->member->id]);
        $response = $this->get($this->url());
        $this->assertSame(100, $response->viewData('summary')['percentage']);
        $this->assertSame(2, $response->viewData('summary')['reported']);
    }

    public function test_service_month_and_status_filters_keep_summary_honest(): void
    {
        $midweek = Service::create(['name' => 'Midweek']);
        $this->report('2026-12-06', [$this->member->id]);
        $this->report('2026-12-10', []);
        $this->report('2026-11-29', [$this->member->id]);
        $this->report('2026-12-09', [], service: $midweek);
        $response = $this->get($this->url(['month' => '2026-12', 'service_id' => $this->sunday->id, 'status' => 'present']))->assertOk();
        $this->assertSame(1, $response->viewData('attendances')->total());
        $this->assertSame('2026-12-06', $response->viewData('attendances')->first()['date']);
        $this->assertSame(2, $response->viewData('summary')['reported']);
        $this->assertSame(50, $response->viewData('summary')['percentage']);
        $this->assertSame('December 2026', $response->viewData('periodLabel'));
    }

    public function test_admin_keeps_confirmed_historical_attendance_but_never_infers_absence_in_other_groups(): void
    {
        $former = $this->group('Former');
        $unrelated = $this->group('Unrelated');
        $this->report('2026-11-29', [$this->member->id], group: $former);
        $this->report('2026-11-22', [], group: $former);
        $this->report('2026-12-06', [$this->member->id + 10], group: $unrelated);
        $this->report('2026-12-09', [], group: $this->group);
        $response = $this->get($this->url())->assertOk()->assertSee('Former')->assertDontSee('Unrelated');
        $this->assertSame(2, $response->viewData('attendances')->total());
        $this->assertSame(1, $response->viewData('summary')['absent']);
    }

    public function test_bacenta_is_limited_to_own_members_and_reports(): void
    {
        $other = $this->group('Private other group');
        $outsider = Member::create(['first_name' => 'Outside', 'last_name' => 'Member', 'phone' => '+255700200000', 'bacenta_id' => $other->id]);
        $this->report('2026-12-06', [$this->member->id], group: $other);
        $this->report('2026-12-09', []);
        $this->actingAs($this->group, 'bacenta')->get(route('members.attendance', $outsider))->assertNotFound();
        $response = $this->get(route('members.attendance', $this->member))->assertOk()->assertDontSee('Private other group')
            ->assertSee(route('members.detail', $this->member))->assertDontSee(route('member.details', $this->member));
        $this->assertSame(1, $response->viewData('attendances')->total());
        $this->assertSame(0, $response->viewData('summary')['present']);
    }

    public function test_dates_before_joining_do_not_infer_absence_but_explicit_presence_is_preserved(): void
    {
        $this->member->update(['joined_at' => '2026-12-05']);
        $this->report('2026-11-22', []);
        $this->report('2026-11-29', [$this->member->id]);
        $this->report('2026-12-06', []);
        $response = $this->get($this->url())->assertOk();
        $this->assertSame(['2026-12-06', '2026-11-29'], $response->viewData('attendances')->pluck('date')->all());
    }

    public function test_same_service_recorded_across_groups_is_not_counted_twice(): void
    {
        $this->report('2026-12-06', []);
        $this->report('2026-12-06', [$this->member->id], group: $this->group('Former'));
        $response = $this->get($this->url())->assertOk();
        $this->assertSame(1, $response->viewData('summary')['reported']);
        $this->assertSame(1, $response->viewData('summary')['present']);
    }

    public function test_pagination_preserves_filters_and_uses_totals_for_the_whole_selection(): void
    {
        foreach (range(1, 24) as $day) {
            $this->report('2026-11-'.str_pad($day, 2, '0', STR_PAD_LEFT), [$this->member->id]);
        }
        $response = $this->get($this->url(['month' => '2026-11', 'status' => 'present', 'page' => 2]))->assertOk();
        $rows = $response->viewData('attendances');
        $this->assertCount(4, $rows);
        $this->assertSame(24, $rows->total());
        $this->assertSame(24, $response->viewData('summary')['present']);
        $this->assertStringContainsString('month=2026-11', $rows->url(1));
        $this->assertStringContainsString('status=present', $rows->url(1));
        $this->assertSame('2026-11-04', $rows->first()['date']);
    }

    public function test_empty_history_and_empty_status_results_have_clear_states(): void
    {
        $this->get($this->url())->assertOk()->assertSee('A new chapter, waiting to be recorded.')
            ->assertViewHas('summary', fn ($value) => $value['percentage'] === null && $value['reported'] === 0);
        $this->report('2026-12-06', []);
        $this->get($this->url(['status' => 'present']))->assertOk()->assertSee('No entries with this status.');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        foreach (['service_id' => 999, 'month' => '2026-13', 'status' => 'invalid', 'page' => 0] as $field => $value) {
            $this->from($this->url())->get($this->url([$field => $value]))->assertSessionHasErrors($field);
        }
        $this->from($this->url())->get($this->url(['month' => '2027-01']))->assertSessionHasErrors('month');
    }

    private function url(array $filters = []): string
    {
        return route('member.attendance', ['id' => $this->member->id] + $filters);
    }

    private function group(string $name): Bacenta
    {
        return Bacenta::forceCreate(['bacenta_name' => $name, 'username' => $name, 'password' => 'unused', 'location' => 'Arusha', 'is_active' => true]);
    }

    private function report(string $date, array $ids, ?Bacenta $group = null, ?Service $service = null, ?int $count = null): MembershipAttendance
    {
        return MembershipAttendance::create(['service_id' => ($service ?? $this->sunday)->id, 'bacenta_id' => ($group ?? $this->group)->id, 'service_date' => $date, 'user_ids' => $ids, 'member_count' => $count ?? count($ids)]);
    }
}
