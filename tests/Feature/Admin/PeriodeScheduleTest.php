<?php

namespace Tests\Feature\Admin;

use App\Enums\ElectionPeriodStatus;
use App\Models\ElectionPeriod;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodeScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'ADMIN']);
        $this->actingAs($this->admin, 'admin');
    }

    public function test_create_period_with_per_faculty_schedules(): void
    {
        $faculties = Faculty::factory()->count(2)->create(['is_active' => true]);

        $payload = [
            'name' => 'Pemira 2026',
            'year' => 2026,
            'status' => 'DRAFT',
            'schedules' => [
                $faculties[0]->id => [
                    'vote_start_at' => '2026-07-01T08:00',
                    'vote_end_at' => '2026-07-01T16:00',
                ],
                $faculties[1]->id => [
                    'vote_start_at' => '2026-07-02T08:00',
                    'vote_end_at' => '2026-07-02T16:00',
                ],
            ],
        ];

        $response = $this->post(route('admin.periode.store'), $payload);

        $response->assertRedirect(route('admin.periode.index'));
        $this->assertDatabaseCount('election_schedules', 2);

        $period = ElectionPeriod::first();
        $this->assertCount(2, $period->schedules);
    }

    public function test_update_period_syncs_schedules(): void
    {
        $faculties = Faculty::factory()->count(2)->create(['is_active' => true]);
        $period = ElectionPeriod::factory()->create(['status' => ElectionPeriodStatus::Draft]);
        ElectionSchedule::factory()->create([
            'period_id' => $period->id,
            'scope_faculty_id' => $faculties[0]->id,
            'vote_start_at' => '2026-06-01 08:00:00',
            'vote_end_at' => '2026-06-01 16:00:00',
        ]);

        $payload = [
            'name' => $period->name,
            'year' => $period->year,
            'status' => 'DRAFT',
            'schedules' => [
                $faculties[1]->id => [
                    'vote_start_at' => '2026-07-01T08:00',
                    'vote_end_at' => '2026-07-01T16:00',
                ],
            ],
        ];

        $this->put(route('admin.periode.update', $period), $payload);

        $this->assertDatabaseCount('election_schedules', 1);
        $this->assertDatabaseHas('election_schedules', [
            'period_id' => $period->id,
            'scope_faculty_id' => $faculties[1]->id,
        ]);
        $this->assertDatabaseMissing('election_schedules', [
            'scope_faculty_id' => $faculties[0]->id,
        ]);
    }

    public function test_cannot_set_status_voting_when_faculty_missing_schedule(): void
    {
        $faculties = Faculty::factory()->count(2)->create(['is_active' => true]);
        $period = ElectionPeriod::factory()->create(['status' => ElectionPeriodStatus::Draft]);

        $payload = [
            'name' => $period->name,
            'year' => $period->year,
            'status' => 'VOTING',
            'schedules' => [
                $faculties[0]->id => [
                    'vote_start_at' => '2026-07-01T08:00',
                    'vote_end_at' => '2026-07-01T16:00',
                ],
            ],
        ];

        $response = $this->put(route('admin.periode.update', $period), $payload);

        $response->assertSessionHasErrors('schedules');
        $this->assertDatabaseHas('election_periods', [
            'id' => $period->id,
            'status' => 'DRAFT',
        ]);
    }

    public function test_can_set_status_voting_when_all_faculties_have_schedule(): void
    {
        $faculties = Faculty::factory()->count(2)->create(['is_active' => true]);
        $period = ElectionPeriod::factory()->create(['status' => ElectionPeriodStatus::Draft]);

        $payload = [
            'name' => $period->name,
            'year' => $period->year,
            'status' => 'VOTING',
            'schedules' => [
                $faculties[0]->id => [
                    'vote_start_at' => '2026-07-01T08:00',
                    'vote_end_at' => '2026-07-01T16:00',
                ],
                $faculties[1]->id => [
                    'vote_start_at' => '2026-07-01T08:00',
                    'vote_end_at' => '2026-07-01T16:00',
                ],
            ],
        ];

        $response = $this->put(route('admin.periode.update', $period), $payload);

        $response->assertRedirect(route('admin.periode.index'));
        $this->assertDatabaseHas('election_periods', [
            'id' => $period->id,
            'status' => 'VOTING',
        ]);
    }

    public function test_schedule_row_with_only_start_is_ignored(): void
    {
        $faculty = Faculty::factory()->create(['is_active' => true]);

        $payload = [
            'name' => 'Pemira Test',
            'year' => 2026,
            'status' => 'DRAFT',
            'schedules' => [
                $faculty->id => [
                    'vote_start_at' => '2026-07-01T08:00',
                    'vote_end_at' => '',
                ],
            ],
        ];

        $this->post(route('admin.periode.store'), $payload);

        $this->assertDatabaseCount('election_schedules', 0);
    }
}
