<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuditLogDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_can_be_created_with_actor_and_metadata_casting(): void
    {
        $actor = User::factory()->admin()->create();

        $log = AuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'action' => 'ACCOUNT_CREATED',
            'target_type' => 'USER',
            'target_id' => $actor->id,
            'safe_metadata' => [
                'role' => 'ADMIN',
                'must_change_password' => true,
            ],
        ]);

        $fresh = $log->fresh();

        $this->assertNotNull($fresh);
        $this->assertSame($actor->id, $fresh->actor->id);
        $this->assertTrue($actor->auditLogs->contains($fresh));
        $this->assertIsArray($fresh->safe_metadata);
        $this->assertSame('ADMIN', $fresh->safe_metadata['role']);
        $this->assertInstanceOf(Carbon::class, $fresh->created_at);
        $this->assertNull(AuditLog::UPDATED_AT);
        $this->assertArrayNotHasKey('password', $fresh->safe_metadata);
    }

    public function test_audit_log_allows_nullable_actor_for_system_events(): void
    {
        $log = AuditLog::query()->create([
            'actor_user_id' => null,
            'action' => 'SCHEDULER_SCAN',
            'target_type' => 'SYSTEM',
            'target_id' => 0,
            'safe_metadata' => ['processed' => 12],
        ]);

        $fresh = $log->fresh();

        $this->assertNull($fresh->actor_user_id);
        $this->assertNull($fresh->actor);
        $this->assertSame(12, $fresh->safe_metadata['processed']);
    }

    public function test_audit_log_uses_empty_array_default_when_safe_metadata_is_omitted(): void
    {
        $actor = User::factory()->admin()->create();

        $log = AuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'action' => 'LOGIN_SUCCESS',
            'target_type' => 'USER',
            'target_id' => $actor->id,
        ]);

        $fresh = $log->fresh();

        $this->assertNotNull($fresh);
        $this->assertIsArray($fresh->safe_metadata);
        $this->assertSame([], $fresh->safe_metadata);
    }

    public function test_user_referenced_by_audit_log_cannot_be_physically_deleted(): void
    {
        $actor = User::factory()->admin()->create();

        AuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'action' => 'ACCOUNT_LOCKED',
            'target_type' => 'USER',
            'target_id' => $actor->id,
            'safe_metadata' => ['reason' => 'Policy violation'],
        ]);

        $this->expectException(QueryException::class);

        $actor->delete();
    }
}
