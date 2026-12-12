<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignHistory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_repeatable_without_replacing_accounts(): void
    {
        config(['demo.password' => 'Testing-Password-123!']);
        $this->seed(DatabaseSeeder::class);
        $agency = User::where('email', 'agencia@example.test')->firstOrFail();
        $originalHash = $agency->password;
        config(['demo.password' => 'Another-Testing-Password!']);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(1, User::where('role', User::AGENCY)->count());
        $this->assertSame(2, User::where('role', User::CLIENT)->count());
        $this->assertSame(3, Campaign::count());
        $this->assertSame(5, CampaignHistory::count());
        $this->assertSame($originalHash, $agency->fresh()->password);
    }
}
