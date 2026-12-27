<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\Camp;
use App\Models\DistributionEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class FieldSuiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanad.demo' => true]);
        $this->seed();
    }

    private function user($name = 'admin')
    {
        return User::whereEmail($name.'@sanad.test')->sole();
    }

    private function manager()
    {
        $a = Association::create(['name' => 'Test', 'registration_number' => Str::random(8), 'office_address' => 'test', 'status' => 'approved']);

        return $a->users()->create(['role_id' => Role::whereCode('association_manager')->value('id'), 'full_name' => 'Test', 'email' => Str::random(10).'@example.test', 'password' => Str::random(20), 'status' => 'active']);
    }

    public function test_sensitive_roles_can_work_without_enrollment_and_audit_export_is_restricted(): void
    {
        $this->actingAs($this->user())->get(route('audit'))->assertOk();
        $this->get(route('security'))->assertOk();
        $this->actingAs($this->manager())->get(route('association.workspace'))->assertOk();
        $this->get(route('audit', ['format' => 'csv']))->assertForbidden();
        $export = $this->actingAs($this->user())->get(route('audit', ['format' => 'csv']));
        $export->assertDownload('sanad-audit.csv');
        $this->assertStringContainsString('actor_user_id', $export->streamedContent());
    }

    private function key()
    {
        return ['submission_key' => (string) Str::uuid()];
    }

    public function test_needs()
    {
        $c = Camp::whereCampCode('CMP-001')->sole();
        $this->actingAs($this->user('representative'))->get('/needs')->assertOk();
        $this->post('/needs', $this->key() + ['camp_id' => $c->id, 'item' => 'water', 'quantity' => 10, 'unit' => 'L', 'due' => today()->toDateString()])->assertSessionHasNoErrors();
        $m = $this->manager();
        $this->actingAs($m)->get('/needs')->assertOk()->assertSee('water');
        $this->post('/needs/1/pledges', $this->key() + ['quantity' => 7])->assertSessionHasNoErrors();
        $this->post('/needs/1/pledges', $this->key() + ['quantity' => 5])->assertSessionHasErrors('quantity');
        $d = $this->key() + ['quantity' => 4];
        $this->actingAs($this->user('representative'))->get('/needs')->assertOk();
        $this->post('/pledges/1', $d)->assertSessionHasNoErrors();
        $this->post('/pledges/1', $d)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('association_deliveries', 1);
        $this->assertDatabaseHas('pledges', ['received' => 4]);
    }

    public function test_stock()
    {
        $m = $this->manager();
        $this->actingAs($m)->get('/stock')->assertOk();
        foreach (['a', 'b'] as $name) {
            $this->post('/stock', ['kind' => 'depot', 'name' => $name])->assertSessionHasNoErrors();
        }
        $d = $this->key() + ['kind' => 'in', 'quantity' => 20, 'depot' => 1, 'item' => 'water', 'unit' => 'L'];
        $this->post('/stock', $d)->assertSessionHasNoErrors();
        $this->post('/stock', $d)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('lots', 1);
        $this->post('/stock', $this->key() + ['kind' => 'transfer', 'depot' => 2, 'quantity' => 5, 'lot' => 1])->assertSessionHasNoErrors();
        $this->post('/stock', $this->key() + ['kind' => 'out', 'lot' => 1, 'quantity' => 16])->assertSessionHasErrors('quantity');
        $this->get('/stock')->assertOk()->assertSee('water');
        $this->assertEquals(20, DB::table('lots')->sum('balance'));
        $this->actingAs($this->manager())->get('/stock')->assertDontSee('water');
        $this->post('/stock', $this->key() + ['kind' => 'out', 'lot' => 1, 'quantity' => 3])->assertNotFound();
    }

    public function test_association_transfers_stock_to_an_assigned_camp_without_access_to_its_balance(): void
    {
        $rep = $this->user('representative');
        $camp = Camp::whereCampCode('CMP-001')->sole();
        $this->actingAs($rep)->post('/stock', ['kind'=>'depot','camp_id'=>$camp->id,'name'=>'Field'])->assertRedirect();
        $field = DB::table('depots')->where('camp_id', $camp->id)->value('id');
        $manager = $this->manager();
        $this->actingAs($manager)->post('/stock', ['kind'=>'depot','name'=>'Main'])->assertRedirect();
        $main = DB::table('depots')->where('association_id', $manager->association_id)->value('id');
        $this->post('/stock', $this->key()+['kind'=>'in','depot'=>$main,'item'=>'Rice','unit'=>'kg','quantity'=>20])->assertRedirect();
        $lot = DB::table('lots')->where('depot_id', $main)->value('id');
        $transfer = $this->key()+['kind'=>'transfer','lot'=>$lot,'depot'=>$field,'quantity'=>8];
        $this->post('/stock', $transfer)->assertRedirect();
        $this->post('/stock', $transfer)->assertRedirect();
        $this->assertDatabaseHas('lots', ['depot_id'=>$field,'balance'=>8]);
        $this->assertDatabaseHas('lots', ['depot_id'=>$main,'balance'=>12]);
        $fieldLot = DB::table('lots')->where('depot_id',$field)->value('id');
        $this->post('/stock', $this->key()+['kind'=>'out','lot'=>$fieldLot,'quantity'=>1])->assertNotFound();
        $this->actingAs($rep)->get('/stock')->assertOk()->assertSee('Rice');
        $this->post('/stock', $this->key()+['kind'=>'out','lot'=>$lot,'quantity'=>1])->assertNotFound();
    }

    public function test_campaign_from_announcement_through_stock_scan_and_retried_partial_receipt(): void
    {
        $event = DistributionEvent::orderBy('id')->firstOrFail();
        $allocation = $event->allocation;
        $camp = $allocation->camp;
        $row = $event->records()->whereStatus('not_received')->firstOrFail();
        $unit = $allocation->campaign->aidType->unit;
        $quantity = $allocation->units_per_household;
        $manager = $this->manager();
        $this->actingAs($manager)->post(route('association.announcements.store', $camp), $this->key() + [
            'title' => 'Field campaign', 'scheduled_on' => now('Asia/Gaza')->toDateString(),
        ])->assertRedirect();
        $announcement = DB::table('campaign_announcements')->where('title', 'Field campaign')->sole();
        $progress = route('community.progress', $announcement->id);
        $this->actingAs($this->user())->post(route('admin.campaign-link', $allocation), ['announcement' => $announcement->id])->assertRedirect();
        $this->post(route('family.change', $row->household), ['kind' => 'issue'])->assertRedirect();
        $card = decrypt(DB::table('family_cards')->where('household_id', $row->household_id)->value('token'));
        $this->actingAs($this->user('representative'))->post('/stock', ['kind'=>'depot','camp_id'=>$camp->id,'name'=>'Field'])->assertRedirect();
        $field = DB::table('depots')->where('camp_id', $camp->id)->value('id');
        $this->actingAs($manager)->post('/stock', ['kind'=>'depot','name'=>'Main'])->assertRedirect();
        $main = DB::table('depots')->where('association_id',$manager->association_id)->value('id');
        $this->post('/stock', $this->key()+['kind'=>'in','depot'=>$main,'item'=>'Food','unit'=>$unit,'quantity'=>$quantity])->assertRedirect();
        $lot = DB::table('lots')->where('depot_id',$main)->value('id');
        $this->post('/stock', $this->key()+['kind'=>'transfer','lot'=>$lot,'quantity'=>$quantity,'depot'=>$field,'announcement_id'=>$announcement->id])->assertRedirect();
        $this->actingAs($this->user('representative'))->get('/stock')->assertOk()->assertSee('Food');
        $this->actingAs($this->user('distribution'))->post(route('records.scan',$event), ['card'=>$card])->assertRedirect();
        $url = route('records.deliver', [$event,$row]);
        $headers = ['X-Sanad-Form'=>'confirm','X-Sanad-Owner'=>(string)auth()->id()];
        $partial = $this->key()+['units'=>1,'expected'=>0];
        $before = DB::table('distribution_records')->whereIn('event_id',$allocation->events()->select('id'))->where('status','!=','cancelled')->sum('units_received');
        $this->postJson($url,$partial,$headers)->assertJson(['confirmed'=>true]);
        // A successful response lost in transit results in the same request being replayed.
        $this->postJson($url,$partial,$headers)->assertJson(['confirmed'=>true]);
        $this->assertSame(1,$row->fresh()->units_received);
        $this->postJson($url,$this->key()+['units'=>$quantity-1,'expected'=>1],$headers)->assertJson(['confirmed'=>true]);
        $this->get(route('records.receipt',[$event,$row]))->assertOk()->assertSee($row->fresh()->receipt_reference);
        $this->post(route('logout'));
        $this->get($progress)->assertOk()->assertSee($manager->association->name)->assertSee($camp->name)
            ->assertSee($allocation->planned_units.' '.$unit)->assertSee('Food')->assertSee(($before+$quantity).' '.$unit)
            ->assertDontSee($row->household->household_code);
    }

    public function test_cards_and_partial_delivery()
    {
        $event = DistributionEvent::orderBy('id')->first();
        $row = $event->records()->whereStatus('not_received')->first();
        $h = $row->household;
        $this->actingAs($this->user())->get('/field-map')->assertOk();
        $this->post(route('family.change', $h), ['kind' => 'issue'])->assertRedirect();
        $this->get(route('family.show', $h))->assertOk();
        $this->get(route('family.qr', $h))->assertOk()->assertHeader('Content-Type', 'image/png');
        $key = decrypt(DB::table('family_cards')->value('token'));
        $this->actingAs($this->user('distribution'))->post(route('records.scan', $event), ['card' => $key])->assertRedirect(route('distribution.show', [$event, 'record' => $row->id]));
        $this->get(route('distribution.show', $event))->assertOk();
        $url = route('records.deliver', [$event, $row]);
        $this->post($url, ['units' => 1, 'expected' => 0])->assertSessionHasNoErrors();
        $this->post($url, ['units' => 1, 'expected' => 0])->assertSessionHasErrors('units');
        $this->assertSame(1, $row->fresh()->units_received);
        $this->post($url)->assertSessionHasNoErrors();
        $this->assertSame('delivered', $row->fresh()->status);
        $this->actingAs($this->user())->post(route('family.change', $h), ['kind' => 'revoke']);
        $this->post(route('records.scan', $event), ['card' => $key])->assertSessionHasErrors('card');
    }

    public function test_transfer()
    {
        $h = Camp::whereCampCode('CMP-004')->sole()->households()->first();
        $this->actingAs($this->user())->post(route('family.change', $h), ['kind' => 'position', 'x' => 1, 'y' => 2, 'sector' => 'A'])->assertSessionHasNoErrors();
        $this->get(route('map', ['camp_id' => $h->camp_id]))->assertSee($h->household_code);
        $this->post(route('family.change', $h), ['kind' => 'move', 'destination' => Camp::whereCampCode('CMP-003')->value('id'), 'shelter_code' => 'new-test'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('family_moves', 1);
        $this->assertDatabaseCount('shelter_positions', 0);
    }

    public function test_center()
    {
        $rep = $this->user('representative');
        $this->actingAs($rep)->post('/center', ['kind' => 'ticket', 'body' => 'ticket-test'])->assertRedirect();
        $this->actingAs($this->user('distribution'))->get('/center')->assertOk()->assertDontSee('ticket-test');
        $this->actingAs($this->user())->post('/center', ['kind' => 'news', 'body' => 'announcement', 'audience' => 'representative'])->assertRedirect();
        $this->get('/center')->assertOk()->assertSee('ticket-test');
        $this->post('/center', ['kind' => 'reply', 'ticket' => 1, 'state' => 'closed', 'answer' => 'solution'])->assertRedirect();
        $this->actingAs($rep)->get('/center')->assertSee('announcement')->assertSee('solution');
        $this->post('/center', ['kind' => 'rate', 'ticket' => 1, 'rating' => 5])->assertRedirect();
        $this->assertDatabaseHas('tickets', ['rating' => 5]);
        $this->post('/center', ['kind' => 'pin', 'contact' => $this->user()->id])->assertRedirect();
        $this->get('/messages')->assertOk();
    }

    public function test_insights()
    {
        $this->actingAs($this->user())->get('/insights')->assertOk()->assertSee('الفترة الحالية');
        $this->get('/insights?format=xlsx')->assertDownload('sanad-periods.xlsx');
        $this->actingAs($this->user('representative'))->get('/insights?format=xlsx')->assertForbidden();
        $this->actingAs($this->manager())->get('/insights')->assertOk()->assertSee('لا توجد تسليمات في الفترتين.');
    }

    public function test_second_factor()
    {
        $u = $this->user();
        $pwd = 'Sanad-Demo-2026!';
        $this->actingAs($u)->post('/security', ['kind' => 'start', 'current_password' => $pwd])->assertSessionHasNoErrors();
        $secret = session('setup.key');
        $this->get('/security')->assertOk()->assertSee($secret);
        $otp = new Google2FA;
        $this->post('/security', ['kind' => 'enable', 'current_password' => $pwd, 'otp' => $otp->getCurrentOtp($secret)])->assertSessionHasNoErrors();
        $recovery = session('saved_recovery');
        $this->assertNotEmpty($recovery);
        $this->assertNotSame($secret, $u->fresh()->getRawOriginal('otp_secret'));
        $this->post('/logout');
        $d = ['email' => $u->email, 'password' => $pwd];
        $this->post('/login/association', $d)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login/association', $d + ['otp' => $recovery])->assertRedirect(route('security'));
        $this->post('/security', ['kind' => 'disable', 'current_password' => $pwd])->assertSessionHasNoErrors();
        $this->assertNull($u->fresh()->otp_secret);
    }

    public function test_interface_settings_and_idle_logout(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/preferences')->assertOk();
        $this->post('/preferences', ['scale' => 120, 'idle' => 5])->assertSessionHasErrors('scale');
        $this->post('/preferences', ['scale' => 125, 'idle' => 5, 'field' => 1, 'favorites' => ['needs']])->assertSessionHasNoErrors();
        $this->get('/preferences')->assertOk()->assertSee('data-scale="125"', false)->assertSee('data-field="1"', false);
        $this->assertDatabaseHas('account_options',['user_id' => $user->id]);
        $this->post('/preferences/activity')->assertNoContent();
        $this->withSession(['last_active' => time() - 310])->get('/center')->assertRedirect(route('login'));
        $this->assertGuest();
    }
    public function test_delivery_checks_the_entire_campaign_after_moving(): void
    {
        $event = DistributionEvent::orderBy('id')->first();
        $row = $event->records()->whereStatus('not_received')->firstOrFail();
        $allocation = $event->allocation->replicate();
        $allocation->camp_id = Camp::whereNotIn('id', $allocation->campaign->allocations()->select('camp_id'))->firstOrFail()->id;
        $allocation->save();
        $earlier = $event->replicate();
        $earlier->allocation_id = $allocation->id;
        $earlier->status = 'completed';
        $earlier->save();
        $receipt = $row->replicate();
        $receipt->event_id = $earlier->id;
        $receipt->status = 'delivered';
        $receipt->units_received = $allocation->units_per_household;
        $receipt->receipt_reference = 'RC-PREVIOUS';
        $receipt->received_at = now();
        $receipt->save();
        $this->actingAs($this->user('distribution'))->post(route('records.deliver', [$event, $row]))
            ->assertSessionHasErrors(['delivery' => __('استلمت الأسرة في هذه الحملة مسبقًا.')]);
        $this->assertSame(0, $row->fresh()->units_received);
    }
}
