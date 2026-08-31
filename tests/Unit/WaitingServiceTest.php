<?php

namespace Tests\Unit;

use App\Enums\WaitingStatus;
use App\Enums\WaitingType;
use App\Models\Project;
use App\Models\WaitingItem;
use App\Services\WaitingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaitingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_follow_up_due_when_next_followup_is_past(): void
    {
        $item = WaitingItem::factory()->create([
            'waiting_for_type' => WaitingType::Client,
            'waiting_since' => now()->subDays(2),
            'next_followup_at' => now()->subHour(),
            'stale_after_days' => 5,
            'status' => WaitingStatus::Open,
        ]);

        $this->assertTrue($item->isFollowUpDue());
        $this->assertSame(WaitingStatus::FollowUpDue, app(WaitingService::class)->resolveStatus($item));
    }

    public function test_stale_when_waiting_age_exceeds_threshold(): void
    {
        $item = WaitingItem::factory()->create([
            'waiting_since' => now()->subDays(8),
            'next_followup_at' => now()->addDay(),
            'stale_after_days' => 5,
            'status' => WaitingStatus::Open,
        ]);

        $this->assertTrue(app(WaitingService::class)->isStale($item));
        $this->assertSame(WaitingStatus::Stale, app(WaitingService::class)->resolveStatus($item));
    }

    public function test_stale_waiting_makes_project_health_at_least_yellow(): void
    {
        $project = Project::factory()->create();
        WaitingItem::factory()->create([
            'project_id' => $project->id,
            'waiting_since' => now()->subDays(10),
            'stale_after_days' => 3,
            'status' => WaitingStatus::Open,
            'next_followup_at' => now()->addDay(),
        ]);

        app(WaitingService::class)->refreshOpenItems();

        $this->assertSame('YELLOW', $project->fresh()->health->value);
    }
}
