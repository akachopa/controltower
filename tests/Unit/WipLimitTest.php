<?php

namespace Tests\Unit;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use App\Exceptions\WipLimitExceededException;
use App\Models\Project;
use App\Models\User;
use App\Services\WipLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WipLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_third_development_project_exceeds_default_limit(): void
    {
        $user = User::factory()->create();

        Project::factory()->count(2)->create([
            'owner_user_id' => $user->id,
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::Delivery,
        ]);

        $incoming = Project::factory()->make([
            'owner_user_id' => $user->id,
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::Committed,
        ]);

        $service = app(WipLimitService::class);

        $this->assertSame(2, $service->activeDevelopmentCount($user->id));
        $this->assertTrue($service->wouldExceed($incoming, ProjectStage::Delivery));

        $this->expectException(WipLimitExceededException::class);
        $service->guard($incoming, false, ProjectStage::Delivery);
    }

    public function test_override_allows_exceeding_wip(): void
    {
        $user = User::factory()->create();
        Project::factory()->count(2)->create([
            'owner_user_id' => $user->id,
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::Delivery,
        ]);

        $incoming = Project::factory()->make([
            'owner_user_id' => $user->id,
            'category' => ProjectCategory::ClientProject,
            'stage' => ProjectStage::Committed,
        ]);

        app(WipLimitService::class)->guard($incoming, true, ProjectStage::Delivery);

        $this->assertTrue(true);
    }
}
