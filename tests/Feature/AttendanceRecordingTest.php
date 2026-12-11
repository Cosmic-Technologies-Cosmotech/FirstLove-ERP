<?php

namespace Tests\Feature;

use App\Models\Bacenta;
use App\Models\BusingAttendance;
use App\Models\Service;
use App\Models\User;
use App\Models\UsherHeadcount;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceRecordingTest extends TestCase
{
    use RefreshDatabase;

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
        Carbon::setTestNow('2026-12-11 12:00:00');
        $this->actingAs(User::factory()->create());
        $this->sunday = Service::create(['name' => 'Sunday Service', 'sunday_service' => true, 'bacenta_level' => false]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_recording_pages_load_sunday_and_latest_calendar_sunday_with_existing_counts(): void
    {
        $group = $this->group('Central');
        $headcount = $this->headcount('2026-12-06', 52);
        $this->headcount('2026-11-29', 30);
        $this->bus($group, 12);
        $this->get(route('attendance.record'))->assertOk()->assertSee('rc-entry')->assertViewHas('serviceDate', '2026-12-06')
            ->assertViewHas('currentHeadcount', fn ($record) => $record->is($headcount))
            ->assertViewHas('headcounts', fn ($records) => $records->first()->is($headcount));
        $this->get(route('attendance.busing'))->assertOk()->assertSee('rc-busing-form')
            ->assertViewHas('savedCounts', fn ($counts) => $counts->get($group->id) === 12);
    }

    public function test_headcount_can_be_created_as_zero_then_corrected_without_a_duplicate(): void
    {
        $revision = $this->revision('attendance.record');
        $data = $this->selection() + ['headcount' => 0, 'revision' => $revision];
        $this->post(route('attendance.headcount'), $data)->assertSessionHasNoErrors()->assertRedirect(route('attendance.record', $this->selection()));
        $record = UsherHeadcount::firstOrFail();
        $data = array_replace($data, ['entry_id' => $record->id, 'headcount' => 47, 'revision' => $this->revision('attendance.record')]);
        $this->post(route('attendance.headcount'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('usher_headcounts', 1);
        $this->assertDatabaseHas('usher_headcounts', ['id' => $record->id, 'headcount' => 47]);
        $this->get(route('attendance.index', $this->selection()))->assertViewHas('headcountTotal', 47);
    }

    public function test_headcount_rejects_stale_submissions_and_cross_service_entry_ids(): void
    {
        $revision = $this->revision('attendance.record');
        $record = $this->headcount('2026-12-06', 50);
        $this->from(route('attendance.record'))->post(route('attendance.headcount'), $this->selection() + ['headcount' => 80, 'revision' => $revision])
            ->assertSessionHasErrors('revision');
        $other = $this->headcount('2026-11-29', 25);
        $this->post(route('attendance.headcount'), $this->selection() + ['headcount' => 80, 'entry_id' => $other->id, 'revision' => $this->revision('attendance.record')])
            ->assertSessionHasErrors('headcount');
        $this->assertSame(50, $record->fresh()->headcount);
        $this->assertSame(25, $other->fresh()->headcount);
    }

    public function test_existing_multiple_headcounts_can_be_edited_individually_without_removing_history(): void
    {
        $first = $this->headcount('2026-12-06', 30);
        $second = $this->headcount('2026-12-06', 20);
        $response = $this->get(route('attendance.record', ['entry_id' => $first->id]))->assertOk()->assertSee('existing entries');
        $this->post(route('attendance.headcount'), $this->selection() + ['entry_id' => $first->id, 'headcount' => 31, 'revision' => $response->viewData('revision')])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('usher_headcounts', 2);
        $this->assertSame(20, $second->fresh()->headcount);
    }

    public function test_invalid_headcounts_services_and_dates_are_rejected(): void
    {
        $bacentaService = Service::create(['name' => 'Bacenta', 'bacenta_level' => true]);
        $base = $this->selection() + ['headcount' => 5, 'revision' => $this->revision('attendance.record')];
        foreach ([['headcount' => -1], ['headcount' => 1.5], ['headcount' => 2147483648], ['service_id' => 999], ['service_id' => $bacentaService->id], ['service_date' => '2026-12-13'], ['service_date' => 'invalid']] as $invalid) {
            $this->from(route('attendance.record'))->post(route('attendance.headcount'), array_replace($base, $invalid))->assertSessionHasErrors(array_key_first($invalid));
        }
        $this->assertDatabaseCount('usher_headcounts', 0);
    }

    public function test_busing_accepts_partial_counts_zero_and_inactive_groups_then_updates_in_place(): void
    {
        $one = $this->group('Central');
        $two = $this->group('Njiro');
        $three = $this->group('Moshono', false);
        $data = $this->selection() + ['counts' => [$one->id => 10, $two->id => '', $three->id => 0], 'revision' => $this->revision('attendance.busing')];
        $this->post(route('attendance.busing.submit'), $data)->assertSessionHasNoErrors()->assertRedirect(route('attendance.busing', $this->selection()));
        $this->assertDatabaseCount('busing_attendances', 2);
        $this->assertDatabaseHas('busing_attendances', ['bacenta_id' => $three->id, 'bus_count' => 0]);
        $data['counts'] = [$one->id => 12, $two->id => 4, $three->id => ''];
        $data['revision'] = $this->revision('attendance.busing');
        $this->post(route('attendance.busing.submit'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('busing_attendances', 3);
        $this->get(route('attendance.index', $this->selection()))->assertViewHas('busingTotal', 16);
    }

    public function test_blank_busing_fields_never_erase_saved_values(): void
    {
        $one = $this->group('Central');
        $two = $this->group('Njiro');
        $this->bus($one, 18);
        $this->post(route('attendance.busing.submit'), $this->selection() + ['counts' => [$one->id => '', $two->id => 0], 'revision' => $this->revision('attendance.busing')])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('busing_attendances', ['bacenta_id' => $one->id, 'bus_count' => 18]);
        $this->assertDatabaseHas('busing_attendances', ['bacenta_id' => $two->id, 'bus_count' => 0]);
    }

    public function test_invalid_busing_counts_do_not_save_any_part_of_a_submission(): void
    {
        $one = $this->group('Central');
        $two = $this->group('Njiro');
        $base = $this->selection() + ['revision' => $this->revision('attendance.busing')];
        foreach ([-1, 1.5, 'many', 2147483648] as $invalid) {
            $this->from(route('attendance.busing'))->post(route('attendance.busing.submit'), $base + ['counts' => [$one->id => 12, $two->id => $invalid]])->assertSessionHasErrors('counts.'.$two->id);
        }
        foreach ([[$one->id => null], [999 => 12], ['bad-key' => 12]] as $counts) {
            $this->post(route('attendance.busing.submit'), $base + ['counts' => $counts])->assertSessionHasErrors('counts');
        }
        $this->assertDatabaseCount('busing_attendances', 0);
    }

    public function test_stale_busing_page_does_not_overwrite_another_submission(): void
    {
        $group = $this->group('Central');
        $revision = $this->revision('attendance.busing');
        $this->bus($group, 20);
        $this->from(route('attendance.busing'))->post(route('attendance.busing.submit'), $this->selection() + ['counts' => [$group->id => 30], 'revision' => $revision])->assertSessionHasErrors('revision');
        $this->assertDatabaseHas('busing_attendances', ['bacenta_id' => $group->id, 'bus_count' => 20]);
        $this->assertDatabaseCount('busing_attendances', 1);
    }

    public function test_busing_saves_roll_back_when_legacy_duplicate_records_are_detected(): void
    {
        $one = $this->group('Central');
        $two = $this->group('Njiro');
        $this->bus($two, 5);
        $this->bus($two, 7);
        $this->from(route('attendance.busing'))->post(route('attendance.busing.submit'), $this->selection() + ['counts' => [$one->id => 12, $two->id => 13], 'revision' => $this->revision('attendance.busing')])->assertSessionHasErrors('counts.'.$two->id);
        $this->assertDatabaseCount('busing_attendances', 2);
        $this->assertDatabaseMissing('busing_attendances', ['bacenta_id' => $one->id]);
    }

    public function test_recording_pages_handle_no_services_and_no_bacentas(): void
    {
        $this->sunday->delete();
        $this->get(route('attendance.record'))->assertOk()->assertSee('A service is needed first.');
        $this->get(route('attendance.busing'))->assertOk()->assertSee('Start with a Bacenta.');
    }

    private function revision(string $route): string
    {
        return $this->get(route($route, $this->selection()))->assertOk()->viewData('revision');
    }

    private function selection(): array
    {
        return ['service_id' => $this->sunday->id, 'service_date' => '2026-12-06'];
    }

    private function group(string $name, bool $active = true): Bacenta
    {
        return Bacenta::forceCreate(['bacenta_name' => $name, 'username' => $name, 'password' => 'unused', 'location' => 'Arusha', 'is_active' => $active]);
    }

    private function headcount(string $date, int $count): UsherHeadcount
    {
        return UsherHeadcount::forceCreate(['service_id' => $this->sunday->id, 'service_date' => $date, 'headcount' => $count]);
    }

    private function bus(Bacenta $group, int $count): void
    {
        BusingAttendance::create($this->selection() + ['bacenta_id' => $group->id, 'bus_count' => $count]);
    }
}
