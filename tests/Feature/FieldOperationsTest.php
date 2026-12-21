<?php

namespace Tests\Feature;

use App\Jobs\BuildCoverage;
use App\Models\Area;
use App\Models\Association;
use App\Models\Camp;
use App\Models\Household;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FieldOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanad.demo' => true, 'sanad.queue_exports' => true]);
        $this->seed();
    }

    private function actor(string $role): User
    {
        return User::whereEmail($role.'@sanad.test')->sole();
    }

    public function test_field_confirmation_returns_only_after_success_and_reuses_the_same_receipt(): void
    {
        $camp = Camp::whereCampCode('CMP-001')->sole();
        $this->actingAs($this->actor('registration'))->withHeader('X-Sanad-Form', 'confirm');
        $payload = ['submission_key' => (string) Str::uuid(), 'reference_name' => 'تجريبي', 'declared_size' => 3, 'shelter_code' => 'B-11'];
        $url = route('households.create', $camp);
        $this->postJson($url, ['submission_key' => $payload['submission_key']])->assertUnprocessable();
        $first = $this->postJson($url, $payload)->assertOk()->assertJsonPath('confirmed', true);
        $this->postJson($url, $payload)->assertExactJson($first->json());
        $this->assertDatabaseCount('households', 51);
        $this->get('/messages', ['X-Requested-With' => 'XMLHttpRequest', 'X-Sanad-Fragment' => 'contacts'])
            ->assertOk()->assertHeader('X-Sanad-Unread')->assertHeader('X-Request-ID')
            ->assertSee('data-contacts', false)->assertDontSee('<html', false);
    }

    public function test_a_rolled_back_registration_does_not_leave_a_receipt(): void
    {
        $camp = Camp::firstOrFail();
        $this->actingAs($this->actor('admin'));
        $payload = ['submission_key' => (string) Str::uuid(), 'reference_name' => 'تجريبي', 'declared_size' => 3, 'shelter_code' => 'B-15'];
        $url = route('households.create', $camp);
        DB::beginTransaction();
        $this->post($url, $payload)->assertSessionHasNoErrors();
        DB::rollBack();
        $this->assertDatabaseCount('households', 50);
        $this->post($url, $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('households', 51);
    }

    public function test_replayed_household_and_conflicting_edits(): void
    {
        $camp = Camp::whereCampCode('CMP-001')->sole();
        $this->actingAs($this->actor('representative'));
        $data = ['submission_key' => (string) Str::uuid(), 'reference_name' => 'أُسرة تجريبية', 'shelter_code' => 'lab-22', 'declared_size' => 4];
        $this->post(route('households.create', $camp), $data)->assertSessionHasNoErrors();
        $family = Household::latest('id')->firstOrFail();
        $this->post(route('households.create', $camp), $data)->assertRedirect(route('households.show', $family));
        $this->post(route('households.create', $camp), array_replace($data, ['declared_size' => 5]))->assertSessionHasErrors('submission_key');
        $this->assertDatabaseCount('households', 51);
        $this->post('/registry/search', ['lookup' => 'اسرة تجريبية'])->assertSee($family->household_code);
        $data['revision'] = $family->revision();
        $family->update(['urgent_need' => 'medical']);
        $this->put(route('households.update', $family), $data)->assertSessionHasErrors('revision');
        $this->assertSame('medical', $family->fresh()->urgent_need);
        $camp->assignments()->update(['status' => 'ended']);
        $this->post(route('households.create', $camp), $data)->assertForbidden();
    }

    public function test_organization_receipts_are_scoped_and_cancelled_replays_do_not_redeliver(): void
    {
        $camp = Camp::firstOrFail();
        $data = ['submission_key' => (string) Str::uuid(), 'aid_name' => 'مياه', 'unit' => 'حصة', 'quantity' => 12, 'delivered_at' => now()->subDay()->format('Y-m-d\TH:i')];
        foreach (['A', 'B'] as $id) {
            $org = Association::create(['name' => 'جمعية '.$id, 'registration_number' => $id, 'office_address' => 'تجريبي', 'status' => 'approved']);
            $user = $org->users()->create(['role_id' => Role::whereCode('association_manager')->value('id'), 'status' => 'active',
                'full_name' => 'موظف تجريبي', 'email' => $id.'@example.test', 'password' => Str::random(24)]);
            $this->actingAs($user);
            for ($i = 0; $i < 2; $i++) {
                $this->post(route('association.deliveries.store', $camp), $data)->assertSessionHasNoErrors();
            }
            $delivery = $org->deliveries()->sole();
            $this->delete(route('association.deliveries.cancel', [$camp, $delivery->id]))->assertRedirect();
            $this->post(route('association.deliveries.store', $camp), $data)->assertSessionHasErrors('submission_key');
        }
        $this->assertDatabaseCount('association_deliveries', 2);
    }

    public function test_public_reference_cache_invalidation_and_rollback(): void
    {
        $options = Area::gazaAddressOptions();
        $this->assertNotEmpty($options);
        DB::enableQueryLog();
        $this->assertSame($options, Area::gazaAddressOptions());
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
        $area = Area::gazaLocalities()->firstOrFail();
        DB::beginTransaction();
        $area->update(['name' => 'تغيير مؤقت']);
        DB::rollBack();
        $this->assertSame($options, Area::gazaAddressOptions());
        DB::transaction(fn () => $area->refresh()->update(['name' => 'تغيير دائم']));
        $this->assertNotSame($options, Area::gazaAddressOptions());
    }

    public function test_export_job_rechecks_owner_retries_and_expires(): void
    {
        Queue::fake();
        Storage::fake('local');
        $admin = $this->actor('admin');
        $this->actingAs($admin)->post(route('exports.store'))->assertRedirect();
        Queue::assertPushedOn('reports', BuildCoverage::class);
        $job = Queue::pushed(BuildCoverage::class)->first();
        Camp::firstOrFail()->update(['camp_code' => '=TEST']);
        $job->handle();
        $job->handle();
        $this->get('/reports')->assertOk()->assertSee(route('exports.download', $job->id));
        $url = route('exports.download', $job->id);
        $csv = $this->get($url)->assertDownload('sanad-coverage.csv')->streamedContent();
        $this->assertStringContainsString("'=TEST", $csv);
        $this->assertStringNotContainsString('HH-', $csv);
        $this->actingAs($this->actor('registration'))->get($url)->assertNotFound();
        $this->actingAs($this->actor('representative'))->get($url)->assertForbidden();
        $this->travel(61)->minutes();
        $this->actingAs($admin)->get($url)->assertNotFound();
        $this->artisan('sanad:expire-exports')->assertSuccessful();
        Storage::disk('local')->assertMissing("exports/{$job->id}.csv");
        $this->assertDatabaseCount('report_exports', 0);
    }

    public function test_worker_denies_revoked_accounts_and_handles_failure(): void
    {
        Queue::fake();
        Storage::fake('local');
        $admin = $this->actor('admin');
        $this->actingAs($admin)->post(route('exports.store'))->assertRedirect();
        $job = Queue::pushed(BuildCoverage::class)->first();
        $admin->update(['status' => 'suspended']);
        $job->handle();
        $job->failed();
        $this->assertDatabaseHas('report_exports',['id' => $job->id, 'state' => 'failed']);
        Storage::disk('local')->assertMissing("exports/{$job->id}.csv");
    }
}
