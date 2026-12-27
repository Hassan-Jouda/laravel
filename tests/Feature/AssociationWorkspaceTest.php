<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\Camp;
use App\Models\DistributionEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssociationWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanad.demo' => true]);
        $this->seed();
    }

    public function test_association_registration_requires_platform_approval(): void
    {
        $email = 'director@example.org';
        $password = 'Director-Password-2026!';
        $this->get(route('admin.associations'))->assertRedirect(route('login'));
        $this->get(route('association.workspace'))->assertRedirect(route('login'));
        $this->get(route('associations.apply'))->assertOk()->assertHeader('X-Frame-Options', 'DENY');
        $this->post(route('associations.apply'), [
            'name' => 'جمعية النور', 'registration_number' => 'ngo-001',
            'office_address' => 'مقر اختبار', 'full_name' => 'مدير الاختبار', 'phone' => '0591234567',
            'email' => $email, 'password' => $password, 'password_confirmation' => $password,
            'confirmed' => '1', 'role_id' => Role::where('code', 'admin')->value('id'),
        ])->assertRedirect(route('login.portal', 'association'));
        $association = Association::where('registration_number', 'NGO-001')->sole();
        $this->assertSame('pending', $association->status);
        $this->assertSame('association_manager', $association->manager->role->code);
        $this->assertNotSame('مقر اختبار', $association->getRawOriginal('office_address'));
        $this->post('/login/association', compact('email', 'password'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $admin = User::where('email', 'admin@sanad.test')->sole();
        $this->actingAs($admin)->get(route('admin.associations'))->assertOk()->assertSee($email);
        $this->patch(route('admin.associations.review', $association), ['status' => 'approved', 'confirmed' => '1'])
            ->assertSessionHas('success');
        $this->post(route('logout'));
        $this->post('/login/association', ['email' => strtoupper($email), 'password' => $password])
            ->assertRedirect(route('association.workspace'));
        $this->get(route('dashboard'))->assertRedirect(route('association.workspace'));
        $this->get(route('association.workspace'))->assertOk()->assertSee('جمعية النور');
        $this->get(route('admin.associations'))->assertForbidden();
        $this->get(route('users'))->assertForbidden();
        $this->get(route('audit'))->assertForbidden();
        $this->patch(route('admin.associations.review', $association), ['status' => 'suspended', 'confirmed' => '1'])->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.associations.review', $association), [
            'status' => 'suspended', 'confirmed' => '1',
        ])->assertSessionHas('success');
        $this->actingAs($association->manager->fresh())->get(route('association.workspace'))->assertRedirect(route('login'));
    }

    public function test_each_manager_controls_only_their_employees_and_temporary_passwords_must_change(): void
    {
        $first = $this->manager('A');
        $second = $this->manager('B');
        $email = 'employee@example.org';
        $password = 'Temporary-Password-2026!';
        $this->actingAs($first)->post(route('association.staff.store'), [
            'full_name' => 'موظف جمعية أولى', 'email' => $email, 'password' => $password,
            'association_id' => $second->association_id, 'role_id' => Role::where('code', 'admin')->value('id'),
        ])->assertSessionHas('success');
        $employee = User::where('email', $email)->sole();
        $this->assertSame($first->association_id, $employee->association_id);
        $this->assertSame('association_staff', $employee->role->code);
        $this->assertTrue($employee->must_change_password);
        $this->get(route('association.staff'))->assertOk()->assertSee($email);
        $this->actingAs($second)->get(route('association.staff'))->assertOk()->assertDontSee($email);
        $this->patch(route('association.staff.update', $employee->id), [
            'full_name' => 'Other employee', 'status' => 'suspended',
        ])->assertNotFound();
        $this->assertSame('active', $employee->fresh()->status);

        $this->post(route('logout'));
        $this->post('/login/association', compact('email', 'password'))->assertRedirect(route('association.workspace'));
        $this->get(route('association.workspace'))->assertRedirect(route('association.password'));
        $this->get(route('association.password'))->assertOk();
        $this->put(route('association.password.update'), [
            'current_password' => $password, 'password' => 'Personal-Password-2026!',
            'password_confirmation' => 'Personal-Password-2026!',
        ])->assertRedirect(route('association.workspace'));
        $this->get(route('association.workspace'))->assertOk();
        $this->get(route('association.staff'))->assertForbidden();
        $this->get(route('admin.associations'))->assertForbidden();
        $this->assertFalse($employee->fresh()->must_change_password);
    }

    public function test_shared_history_shows_camp_deliveries_but_never_lists_households(): void
    {
        $first = $this->manager('A');
        $second = $this->manager('B');
        $camp = Camp::where('camp_code', 'CMP-001')->sole();
        $event = DistributionEvent::whereHas('allocation', fn ($allocation) => $allocation->where('camp_id', $camp->id))->firstOrFail();
        $household = $camp->households()->whereIn('id', $event->records()->select('household_id'))->orderBy('id')->firstOrFail();
        $receipt = $event->records()->where('household_id', $household->id)->firstOrFail();
        $receipt->update(['status' => 'delivered', 'received_at' => now()->subDay(), 'units_received' => 25]);
        $this->actingAs($first)->post(route('association.deliveries.store', $camp), [
            'aid_name' => 'طرود نظافة', 'quantity' => 20, 'unit' => 'طرد',
            'details' => 'تسليم دفعة واحدة', 'households_reached' => 18,
            'delivered_at' => now('Asia/Gaza')->subDay()->format('Y-m-d\TH:i'),
            'association_id' => $second->association_id,
        ])->assertSessionHas('success');
        $delivery = $first->association->deliveries()->sole();
        $this->assertSame($first->association_id, $delivery->association_id);

        $this->actingAs($second)->get(route('association.camp', $camp))->assertOk()
            ->assertSee('طرود نظافة')->assertSee('تسليم دفعة واحدة')->assertSee($first->association->name)
            ->assertSee('توزيع عبر سند المخيمات')->assertDontSee($household->household_code)
            ->assertDontSee($household->reference_name)->assertDontSee($receipt->receipt_reference);
        $this->get(route('camps.show', $camp))->assertForbidden();
        $this->get(route('records.receipt', [$event, $receipt]))->assertForbidden();
        $this->delete(route('association.deliveries.cancel', [$camp, $delivery]))->assertNotFound();
        $this->actingAs($first)->delete(route('association.deliveries.cancel', [$camp, $delivery]))
            ->assertSessionHas('success');
        $this->actingAs($second)->get(route('association.camp', $camp))->assertOk()->assertDontSee('طرود نظافة');
    }

    public function test_history_filters_respect_gaza_day_boundaries_source_and_cancellation(): void
    {
        $manager = $this->manager('test');
        $camp = Camp::where('camp_code', 'CMP-001')->sole();
        $this->actingAs($manager);
        $this->get(route('reports.outstanding'))->assertForbidden();
        foreach (['2025-12-10T23:59', '2025-12-11T00:00', '2025-12-11T23:59', '2025-12-12T00:00'] as $time) {
            $this->post(route('association.deliveries.store', $camp), [
                'aid_name' => 'طرود شتوية', 'quantity' => 10, 'unit' => 'طرد', 'delivered_at' => $time,
            ])->assertSessionHasNoErrors();
        }
        $filters = ['camp' => $camp, 'from' => '2025-12-11', 'to' => '2025-12-11', 'aid' => 'شتو', 'source' => 'associations'];
        $this->get(route('association.camp', $filters))->assertOk()
            ->assertViewHas('history', fn ($history) => $history->total() === 2)
            ->assertSee('2025-12-11 00:00')->assertSee('2025-12-11 23:59')->assertDontSee('2025-12-12 00:00');
        $this->get(route('association.camp', [$camp, 'source' => 'sanad']))->assertOk()
            ->assertSee('توزيع عبر سند المخيمات')->assertDontSee('طرود شتوية');
        $this->get(route('association.camp', [$camp, 'aid' => '%']))->assertOk()
            ->assertViewHas('history', fn ($history) => $history->total() === 0);
        $this->get(route('association.camp', [$camp, 'from' => '2025-12-12', 'to' => '2025-12-11']))
            ->assertSessionHasErrors('to');
        $manager->association->deliveries()->update(['cancelled_at' => now()]);
        $this->get(route('association.camp', $filters))->assertOk()->assertDontSee('طرود شتوية');
    }

    public function test_campaign_announcements_are_public_and_owned_by_the_publishing_association(): void
    {
        $owner = $this->manager('owner');
        $other = $this->manager('other');
        $camp = Camp::where('status', 'active')->firstOrFail();
        $payload = ['title' => 'Winter supplies', 'scheduled_on' => now('Asia/Gaza')->addDay()->toDateString(),
            'submission_key' => (string) \Illuminate\Support\Str::uuid(), 'association_id' => $other->association_id];
        $url = route('association.announcements.store', $camp);
        $this->actingAs($owner)->post($url, $payload)->assertRedirect(route('community.campaigns', ['camp' => $camp->id]));
        $this->post($url, $payload)->assertRedirect();
        $this->assertDatabaseCount('campaign_announcements', 1);
        $row = \Illuminate\Support\Facades\DB::table('campaign_announcements')->sole();
        $this->assertEquals($owner->association_id, $row->association_id);
        $this->post(route('logout'));
        $this->get(route('community.campaigns'))->assertOk()->assertSee($payload['title'])->assertSee($camp->name)->assertSee($owner->association->name);
        $cancel = route('association.announcements.withdraw', $row->id);
        $this->actingAs($other)->get(route('community.campaigns'))->assertSee($payload['title'])->assertDontSee($cancel);
        $this->delete($cancel)->assertNotFound();
        $this->actingAs($owner)->delete($cancel)->assertRedirect();
        $this->get(route('community.campaigns'))->assertSee(__('ملغاة'));
    }

    private function manager(string $suffix): User
    {
        $association = Association::create([
            'name' => 'جمعية '.$suffix, 'registration_number' => 'NGO-'.$suffix,
            'office_address' => 'عنوان اختبار', 'status' => 'approved',
        ]);

        return $association->users()->create([
            'role_id' => Role::where('code', 'association_manager')->value('id'),
            'full_name' => 'مدير '.$suffix, 'email' => 'director-'.$suffix.'@example.org',
            'password' => 'Director-Password-2026!', 'status' => 'active',
        ]);
    }
}
