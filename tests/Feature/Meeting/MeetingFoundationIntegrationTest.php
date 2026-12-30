<?php

namespace Tests\Feature\Meeting;

use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class MeetingFoundationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_meetings_and_meeting_participants_tables_and_relationships_work(): void
    {
        $this->assertTrue(Schema::hasColumns('meetings', [
            'id',
            'organizer_id',
            'title',
            'description',
            'start_at',
            'end_at',
            'location_or_link',
            'status',
            'summary',
            'version_no',
            'cancelled_at',
            'completed_at',
        ]));

        $this->assertTrue(Schema::hasColumns('meeting_participants', [
            'id',
            'meeting_id',
            'user_id',
            'response_status',
            'responded_at',
            'is_active_invite',
        ]));

        $this->seed(RoleSeeder::class);
        $organizer = User::factory()->director()->create();
        $attendee = User::factory()->manager()->create();

        $meeting = Meeting::query()->create([
            'organizer_id' => $organizer->id,
            'title' => 'Họp giao ban đầu tuần',
            'description' => 'Cập nhật tiến độ các phòng ban.',
            'start_at' => now('UTC')->addDay(),
            'end_at' => now('UTC')->addDay()->addHour(),
            'location_or_link' => 'Phòng họp A1',
            'status' => 'SCHEDULED',
            'version_no' => 1,
        ]);

        $participant = MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'user_id' => $attendee->id,
            'response_status' => 'PENDING',
            'is_active_invite' => true,
        ]);

        $this->assertSame($organizer->id, $meeting->organizer->id);
        $this->assertSame(1, $meeting->participants()->count());
        $this->assertSame($meeting->id, $participant->meeting->id);
        $this->assertSame($attendee->id, $participant->user->id);

        // Unique (meeting_id, user_id) prevents duplicate participant invitations.
        $this->expectException(QueryException::class);
        MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'user_id' => $attendee->id,
            'response_status' => 'ACCEPTED',
            'is_active_invite' => true,
        ]);
    }

    public function test_meeting_rejects_end_time_not_after_start_time(): void
    {
        $this->seed(RoleSeeder::class);
        $organizer = User::factory()->director()->create();
        $start = now('UTC')->addDay();

        $this->expectException(InvalidArgumentException::class);

        Meeting::query()->create([
            'organizer_id' => $organizer->id,
            'title' => 'Cuộc họp sai thời gian',
            'description' => 'end_at <= start_at',
            'start_at' => $start,
            'end_at' => $start,
            'location_or_link' => 'Online',
            'status' => 'SCHEDULED',
            'version_no' => 1,
        ]);
    }
}
