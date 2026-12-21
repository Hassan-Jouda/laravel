<?php

namespace Tests\Feature;

use App\Models\AidCampaign;
use App\Models\Camp;
use App\Models\DistributionEvent;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoverageReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanad.demo' => true]);
        $this->seed();
        $this->actingAs(User::where('email', 'registration@sanad.test')->sole());
    }

    public function test_totals_cover_all_pages_and_the_list_contains_only_eligible_codes(): void
    {
        $camp = Camp::where('camp_code', 'CMP-001')->sole();
        for ($i = 0; $i < 16; $i++) {
            $extra = $camp->replicate(['source_request_id']);
            $extra->camp_code = 'EMPTY-'.$i;
            $extra->save();
        }
        $this->get(route('reports', ['page' => 2]))->assertOk()
            ->assertViewHas('summary', fn ($s) => $s->eligible === 42 && $s->received === 8 && $s->coverage === 19.0)
            ->assertViewHas('items', fn ($items) => $items->total() === 20 && $items->count() === 5);
        $this->get(route('reports.outstanding'))->assertOk()
            ->assertViewHas('items', fn ($items) => $items->total() === 34)
            ->assertSee('HH-01-006')->assertDontSee('HH-01-001')->assertDontSee('HH-01-005')
            ->assertDontSee('أسرة تجريبية')->assertDontSee('T-06');
        $this->get(route('reports.outstanding', ['code' => 'hh-01-006']))->assertOk()
            ->assertSee('HH-01-006')->assertDontSee('HH-01-007');
    }

    public function test_campaign_counts_distinct_households_and_only_confirmed_receipts_in_scope(): void
    {
        $campaign = AidCampaign::sole();
        $event = DistributionEvent::firstOrFail();
        $camp = $event->allocation->camp;
        $another = $event->replicate();
        $another->event_date = today()->addDay();
        $another->save();
        $delivered = $event->records()->where('status', 'delivered')->firstOrFail();
        $another->records()->create(['household_id' => $delivered->household_id, 'status' => 'not_received',
            'receipt_reference' => Access::code('RC'), 'units_received' => 0, 'recorded_by_user_id' => $delivered->recorded_by_user_id]);
        $cancelled = $event->records()->where('status', 'delivered')->latest('id')->firstOrFail();
        $cancelled->update(['status' => 'cancelled']);
        $cancelled->household->update(['verification_status' => 'needs_review']);
        $scope = ['campaign_id' => $campaign->id, 'area_id' => $camp->area_id];
        $this->get(route('reports', $scope))->assertOk()->assertSee('42.9%')
            ->assertViewHas('summary', fn ($s) => $s->eligible === 7 && $s->received === 3 && $s->outstanding === 4);
        $this->get(route('reports.outstanding', $scope + ['camp_id' => $camp->id]))->assertOk()
            ->assertViewHas('items', fn ($items) => $items->total() === 4)
            ->assertSee($cancelled->household->household_code)->assertDontSee($delivered->household->household_code)
            ->assertDontSee('HH-02-006')->assertDontSee('HH-01-005');
        $this->get(route('reports.outstanding', ['camp_id' => $camp->id]))->assertOk()
            ->assertDontSee($cancelled->household->household_code);
        $csv = $this->get(route('reports', $scope + ['format' => 'csv']))->assertDownload('sanad-coverage.csv')->streamedContent();
        $this->assertStringContainsString('CMP-001,18,80,8,8,7,3,42.9,4', $csv);
        $this->assertStringNotContainsString('CMP-002', $csv);
        $this->assertStringNotContainsString('HH-', $csv);
    }

    public function test_empty_scope_and_restricted_access(): void
    {
        $other = Camp::where('camp_code', 'CMP-003')->sole();
        $filters = ['campaign_id' => AidCampaign::sole()->id, 'area_id' => $other->area_id];
        $this->get(route('reports', $filters))->assertOk()
            ->assertViewHas('summary', fn ($s) => $s->coverage === null && $s->outstanding === 0);
        $this->get(route('reports.outstanding', $filters + ['camp_id' => $other->id]))->assertNotFound();
        foreach (['representative', 'distribution'] as $role) {
            $this->actingAs(User::where('email', $role.'@sanad.test')->sole())
                ->get(route('reports.outstanding'))->assertForbidden();
        }
    }
}
