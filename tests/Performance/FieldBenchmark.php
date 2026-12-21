<?php

namespace Tests\Performance;

use App\Models\Association;
use App\Models\Camp;
use App\Models\CampAllocation;
use App\Models\DistributionRecord;
use App\Models\Household;
use App\Models\Role;
use App\Models\User;
use App\Support\Access;
use App\Support\RegistryLookup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

// Explicit opt-in, outside the normal test suite. No existing DB is opened.
final class FieldBenchmark extends TestCase
{
    public function test_field_workflows(): void
    {
        $this->assertTrue(app()->environment('testing') && config('database.default') === 'sqlite'
            && config('database.connections.sqlite.database') === ':memory:' && ! config('database.connections.sqlite.url')
            && config('cache.default') === 'array' && config('session.driver') === 'array');
        $size = (int) getenv('SANAD_BENCH_SIZE') ?: 10000;
        $this->assertContains($size, [10000, 100000, 500000, 1000000]);
        config(['sanad.demo' => true]);
        $this->artisan('migrate')->assertSuccessful();
        $this->seed();
        $admin = User::whereEmail('admin@sanad.test')->firstOrFail();
        $staff = User::whereEmail('distribution@sanad.test')->firstOrFail();
        $org = Association::create(['name' => 'جمعية تجريبية', 'registration_number' => 'BENCH', 'status' => 'approved', 'office_address' => 'وهمي']);
        $manager = $org->users()->create(['full_name' => 'موظف تجريبي', 'status' => 'active', 'email' => 'bench@example.test',
            'password' => bin2hex(random_bytes(16)), 'role_id' => Role::whereCode('association_manager')->value('id')]);
        $event = $this->generate($size, $admin->id, $staff->id);
        $records = DistributionRecord::whereEventId($event)->whereStatus('not_received')->limit(21)->pluck('id');
        $id = Household::whereHouseholdCode('LAB-1')->value('id');
        $camp = Camp::orderBy('id')->skip(2)->firstOrFail()->id;
        $queries = null;
        $plans = [];
        DB::listen(function ($event) use (&$queries) {
            if (is_array($queries)) {
                $queries[] = [$event->sql, $event->bindings, $event->time];
            }
        });
        $actions = [
            'login' => [null, fn ($i) => $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.($i + 1)])->post('/login/association',
                ['email' => $admin->email, 'password' => 'Sanad-Demo-2026!'])],
            'dashboard' => [$admin, fn () => $this->get('/dashboard')],
            'families' => [$admin, fn () => $this->get("/camps/$camp")],
            'search' => [$admin, fn () => $this->post('/registry/search', ['lookup' => 'أسرة تجريبية رقم 1'])],
            'details' => [$admin, fn () => $this->get("/households/$id")],
            'camps' => [$admin, fn () => $this->get('/camps')],
            'organization' => [$manager, fn () => $this->get(route('association.workspace'))],
            'report' => [$admin, fn () => $this->get('/reports')],
            'csv' => [$admin, fn () => $this->get('/reports?format=csv')],
            'register' => [$admin, fn ($i) => $this->post("/camps/$camp/households", ['shelter_code' => "TEST-$i", 'reference_name' => "اختبار $i", 'declared_size' => 3])],
            'edit' => [$admin, fn ($i) => $this->put("/households/$id", ['shelter_code' => 'B-1', 'reference_name' => "اختبار $i", 'declared_size' => 4])],
            'deliver' => [$staff, fn ($i) => $this->post("/distribution/$event/records/{$records[$i]}/deliver")],
        ];
        foreach ($actions as $name => [$user,$action]) {
            $samples = [];
            for ($i = 0; $i <= 20; $i++) {
                auth()->forgetGuards();
                session()->flush();
                if ($user) {
                    $this->actingAs($user->withoutRelations());
                }
                gc_collect_cycles();
                $queries = [];
                memory_reset_peak_usage();
                $base = memory_get_usage();
                $start = hrtime(true);
                $response = $action($i);
                $body = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : $response->getContent();
                $elapsed = (hrtime(true) - $start) / 1e6;
                $peak = (memory_get_peak_usage() - $base) / 1024;
                $log = $queries;
                $queries = null;
                if (in_array($name, ['register', 'edit', 'deliver', 'login'])) {
                    $response->assertRedirect()->assertSessionHasNoErrors();
                    if ($name === 'login') {
                        $this->assertAuthenticatedAs($admin);
                    }
                    if ($name === 'deliver') {
                        $this->assertSame('delivered', DistributionRecord::findOrFail($records[$i])->status);
                    }
                } else {
                    $response->assertOk();
                }
                if ($name === 'search') {
                    $response->assertSee('LAB-1');
                }
                if ($i === 0) {
                    $cold = round($elapsed, 2);
                    foreach ($log as [$sql,$bindings]) {
                        if (str_starts_with($sql, 'select') && preg_match('/households|persons|distribution_records/', $sql)) {
                            $plans[$name][] = array_column(DB::select('EXPLAIN QUERY PLAN '.$sql, $bindings), 'detail');
                        }
                    }
                } else {
                    $samples[] = [$elapsed, count($log), $peak, strlen($body), count($log) - count(array_unique(array_map('serialize', array_map(fn ($item) => array_slice($item, 0, 2), $log)))), max(array_column($log, 2))];
                }
                unset($response,$body,$log);
            }
            $metric = function ($key, $p = .5) use ($samples) {
                $values = array_column($samples, $key);
                sort($values);

                return round($values[(int) ceil(count($values) * $p) - 1], 2);
            };
            $results[$name] = ['first' => $cold, 'p50' => $metric(0), 'p95' => $metric(0, .95), 'p99' => $metric(0, .99), 'queries' => $metric(1),
                'peakKiB' => $metric(2), 'bytes' => $metric(3), 'duplicate' => $metric(4), 'maxSqlMs' => $metric(5, 1)];
        }
        File::ensureDirectoryExists(base_path('tmp'));
        file_put_contents(base_path("tmp/field-$size.json"), json_encode(compact('results', 'plans'), JSON_PRETTY_PRINT));
        foreach (['dashboard' => 14, 'families' => 12, 'search' => 7, 'report' => 9, 'deliver' => 16] as $workflow => $limit) {
            $this->assertLessThanOrEqual($limit, $results[$workflow]['queries'], $workflow);
        }
    }

    private function generate(int $size, int $admin, int $staff): int
    {
        $camps = Camp::orderBy('id')->pluck('id');
        $camp = $camps[2];
        $total = intdiv($size, 5);
        DB::table('aid_campaigns')->update(['unit_budget' => $size]);
        $allocation = CampAllocation::create(['campaign_id' => DB::table('aid_campaigns')->value('id'), 'camp_id' => $camp,
            'planned_households' => $total, 'planned_units' => $total, 'units_per_household' => 1, 'status' => 'approved', 'assigned_staff_id' => $staff]);
        $event = $allocation->events()->create(['event_date' => today(), 'status' => 'ongoing', 'created_by_user_id' => $admin])->id;
        $offset = Household::max('id');
        for ($n = 1; $n <= $total; $n += 100) {
            $people = $families = $history = [];
            for ($i = $n; $i < $n + 100; $i++) {
                $name = "أسرة تجريبية رقم $i";
                $cid = $camps[($i + 1) % 4];
                $families[] = ['id' => $offset + $i, 'camp_id' => $cid, 'household_code' => "LAB-$i", 'shelter_code' => encrypt("B-$i", false),
                    'shelter_token' => Access::fingerprint("B-$i"), 'declared_size' => 5, 'reference_name' => encrypt($name, false),
                    'name_lookup' => RegistryLookup::name($name), 'registered_at' => now(), 'registered_by_user_id' => $admin,
                    'verification_status' => $i % 6 ? 'verified' : 'needs_review', 'urgent_need' => $i % 17 ? null : 'medical'];
                for ($j = 0; $j < 5; $j++) {
                    $person = "عضو تجريبي $i $j";
                    $people[] = ['household_id' => $offset + $i, 'full_name' => encrypt($person, false), 'name_token' => hash('sha256', $person),
                        'birth_year' => 1980 + $j * 9, 'person_status' => 'active', 'is_household_head' => ! $j, 'head_slot' => $j ? null : 1, 'name_lookup' => $j ? null : RegistryLookup::name($person)];
                }
                if ($cid === $camp) {
                    $sent = $i % 3 !== 0;
                    $history[] = ['event_id' => $event, 'household_id' => $offset + $i, 'recorded_by_user_id' => $staff, 'receipt_reference' => "TEST-$i",
                        'status' => $sent ? 'delivered' : 'not_received', 'units_received' => $sent ? 1 : 0, 'received_at' => $sent ? now() : null];
                }
            }
            DB::table('households')->insert($families);
            DB::table('persons')->insert($people);
            DB::table('distribution_records')->insert($history);
        }

        return $event;
    }
}
