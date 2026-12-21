<?php

namespace Tests\Feature;

use App\Models\AidCampaign;
use App\Mail\RepresentativeActivation;
use App\Models\Area;
use App\Models\Camp;
use App\Models\CampRegistrationRequest;
use App\Models\Complaint;
use App\Models\DistributionEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SanadWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanad.demo' => true]);
        $this->seed();
    }

    private function account(string $role): User
    {
        return User::where('email', $role.'@sanad.test')->firstOrFail();
    }

    public function test_representative_signs_in_only_through_the_representative_portal(): void
    {
        $user = $this->account('representative');
        $credentials = ['email' => $user->email, 'password' => 'Sanad-Demo-2026!'];

        $this->get('/login')->assertOk()->assertSee('/login/association')->assertSee('/login/representative')
            ->assertDontSee($credentials['password']);
        $this->get('/login/unknown')->assertNotFound();
        $this->post('/login/association', $credentials)->assertRedirect('/login/association')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login/representative', $credentials)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_association_login_and_admin_account_filters(): void
    {
        $admin = $this->account('admin');
        $representative = $this->account('representative');
        $credentials = ['email' => $admin->email, 'password' => 'Sanad-Demo-2026!'];

        $this->post('/login/representative', $credentials)->assertRedirect('/login/representative')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login/association', $credentials)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get('/users?portal=association')->assertOk()->assertSee($admin->email)->assertDontSee($representative->email);
        $this->get('/users?portal=representative')->assertOk()->assertSee($representative->email)
            ->assertViewHas('items', fn ($items) => ! $items->getCollection()->contains('id', $admin->id));
    }

    public function test_approved_representative_invitation_creates_an_account_and_assignment_once(): void
    {
        config(['app.url' => 'https://sanad.example.org', 'mail.default' => 'smtp']);
        Mail::fake();
        $camp = Camp::where('camp_code', 'CMP-002')->firstOrFail();
        $email = 'new-representative@example.org';
        $camp->sourceRequest->update(['applicant_email' => $email]);
        $invite = ['email' => $email, 'assignment_type' => 'primary', 'confirmed' => '1'];
        $route = route('assignments.invite', $camp);

        $this->actingAs($this->account('registration'))->post($route, $invite)->assertForbidden();
        $this->actingAs($this->account('admin'))->get(route('assignments', $camp))->assertOk()->assertSee($email);
        $this->post($route, array_replace($invite, ['email' => $this->account('representative')->email]))
            ->assertSessionHasErrors('email');
        $this->post($route, $invite)->assertSessionHas('success');
        $firstLink = Mail::sent(RepresentativeActivation::class)->sole()->activationUrl;

        $this->post($route, $invite)->assertSessionHas('success');
        Mail::assertSent(RepresentativeActivation::class, fn ($mail) => $mail->hasTo($email));
        $link = Mail::sent(RepresentativeActivation::class)->last()->activationUrl;
        $this->assertStringStartsWith('https://sanad.example.org/', $link);
        $this->assertDatabaseMissing('users', compact('email'));
        $this->assertDatabaseHas('representative_invitations', ['token_hash' => hash('sha256', basename($link))]);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get($firstLink)->assertNotFound();
        $this->get($link)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee($camp->name);

        $password = 'Representative-New-Password!';
        $this->post($link, compact('password'))->assertSessionHasErrors('password');
        $activation = ['password' => $password, 'password_confirmation' => $password];
        $this->post($link, $activation)->assertRedirect(route('login.portal', 'representative'));
        $this->post($link, $activation)->assertNotFound();
        $user = User::where('email', $email)->sole();
        $this->assertSame('representative', $user->role->code);
        $this->assertDatabaseHas('camp_assignments', ['camp_id' => $camp->id, 'user_id' => $user->id, 'status' => 'active']);
        $this->post('/login/representative', compact('email', 'password'))->assertRedirect(route('dashboard'));
        $this->get(route('camps.show', $camp))->assertOk();
    }

    public function test_admin_can_rename_accounts_and_replace_own_credentials(): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin)->patch(route('users.rename', $admin), ['full_name' => 'مدير الجمعية'])
            ->assertSessionHas('success');
        $this->assertSame('مدير الجمعية', $admin->fresh()->full_name);

        $this->put(route('users.admin-account'), [
            'admin_email' => 'office@example.org', 'current_password' => 'Sanad-Demo-2026!',
            'password' => 'Official-Password-123', 'password_confirmation' => 'Official-Password-123',
        ])->assertSessionHas('success');
        $this->assertSame('office@example.org', $admin->fresh()->email);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Official-Password-123', $admin->fresh()->password));
    }

    public function test_admin_can_preview_and_revoke_a_local_invitation(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();
        $camp = Camp::where('camp_code', 'CMP-003')->firstOrFail();
        $response = $this->actingAs($this->account('admin'))->post(route('assignments.invite', $camp), [
            'email' => 'local-preview@example.org', 'assignment_type' => 'primary', 'confirmed' => '1',
        ]);
        $response->assertSessionHas('activation_preview');
        $link = session('activation_preview');
        $this->get(route('assignments', $camp))->assertOk()->assertSee($link);
        Mail::assertNothingSent();
        $this->delete(route('assignments.invite.revoke', $camp))->assertSessionHas('success');
        $this->post(route('logout'));
        $this->get($link)->assertNotFound();
    }

    public function test_public_request_privacy_and_single_approval(): void
    {
        $data = [
            'applicant_name' => 'اسم اختباري خاص',
            'applicant_email' => 'applicant@example.org',
            'applicant_phone' => '0001234567',
            'applicant_relation' => 'مندوب مفوض',
            'camp_name' => 'مخيم اختباري جديد',
            'area_id' => Area::gazaLocalities()->where('name', 'غزة')->firstOrFail()->id,
            'street' => 'شارع جمال عبد الناصر (الثلاثيني)',
            'address_description' => 'وصف اختباري',
            'estimated_households' => 12,
            'estimated_residents' => 50,
            'privacy' => true,
        ];

        $this->get('/apply')->assertOk()->assertSee('رقم التواصل')
            ->assertSee('شمال القطاع')->assertSee('وسط القطاع')->assertSee('جنوب القطاع')
            ->assertSee($data['street'])->assertDontSee('المنطقة التجريبية الشمالية');
        $legacyArea = Area::where('name', 'المنطقة التجريبية الشمالية')->firstOrFail();
        $this->post('/apply', array_replace($data, ['area_id' => $legacyArea->id]))->assertSessionHasErrors('area_id');
        $this->post('/apply', array_diff_key($data, ['applicant_phone' => true]))->assertSessionHasErrors('applicant_phone');
        $this->post('/apply', $data)->assertRedirect(route('track'))->assertSessionHas('tracking');
        $application = CampRegistrationRequest::where('camp_name', $data['camp_name'])->firstOrFail();
        $this->assertSame('pending', $application->status);
        $this->assertSame($data['street'], $application->street);
        $this->assertNotSame($data['street'], $application->getRawOriginal('street'));
        $this->assertMatchesRegularExpression('/^REQ-[A-F0-9]{24}$/', $application->tracking_code);
        $this->assertNotSame($data['applicant_name'], $application->getRawOriginal('applicant_name'));
        $this->assertDatabaseMissing('camps', ['source_request_id' => $application->id]);

        $this->post('/track', ['tracking_code' => strtolower($application->tracking_code)])
            ->assertOk()->assertSee('قيد المراجعة')->assertDontSee($data['camp_name'])->assertDontSee($data['applicant_phone']);
        $this->get('/camps')->assertRedirect(route('login'));
        $this->actingAs($this->account('representative'))->post(route('applications.review', $application))->assertForbidden();

        $this->actingAs($this->account('registration'))->get(route('applications.show', $application))->assertOk();
        $this->post(route('applications.review', $application), ['status' => 'needs_info', 'review_notes' => 'اطلب توضيح الصفة.'])
            ->assertSessionHasNoErrors();
        $decision = ['status' => 'approved', 'confirmed' => '1', 'review_notes' => 'اكتمل التحقق.'];
        $this->post(route('applications.review', $application), array_diff_key($decision, ['confirmed' => true]))
            ->assertSessionHasErrors('confirmed');
        $this->post(route('applications.review', $application), $decision)->assertSessionHasNoErrors();
        $this->post(route('applications.review', $application), $decision)->assertSessionHasErrors('status');
        $camp = Camp::where('source_request_id', $application->id)->sole();
        $this->assertSame($data['street'], $camp->street);
        $this->assertSame($data['address_description'], $camp->address_description);
        $this->assertDatabaseHas('audit_logs', ['actor_user_id' => $this->account('registration')->id,
            'action' => 'application.approved', 'target_id' => $application->id]);
    }

    public function test_representative_scope_and_household_duplicate_checks(): void
    {
        $own = Camp::where('camp_code', 'CMP-001')->firstOrFail();
        $other = Camp::where('camp_code', 'CMP-002')->firstOrFail();
        $representative = $this->account('representative');
        $this->actingAs($representative);
        $this->get(route('camps'))->assertOk()->assertSee($own->name)->assertDontSee($other->name);
        $this->get(route('camps.show', $other))->assertForbidden();
        $this->get(route('households.show', $other->households()->firstOrFail()))->assertForbidden();
        $data = ['reference_name' => 'أسرة اختبار', 'shelter_code' => 'T-100', 'declared_size' => 2];
        $this->post(route('households.create', $other), $data)->assertForbidden();
        $this->post(route('households.create', $own), $data)->assertSessionHasNoErrors();
        $this->post(route('households.create', $own), $data)->assertSessionHasErrors('shelter_code');
        $household = $own->households()->latest('id')->firstOrFail();
        $person = ['full_name' => 'فرد اختبار', 'birth_year' => 1980, 'gender' => 'undisclosed', 'is_household_head' => 1, 'reason' => 'تسجيل أولي'];
        $this->post(route('persons.create', $household), $person)->assertSessionHasNoErrors();
        $this->post(route('persons.create', $household), $person)->assertSessionHasErrors('full_name');
        $this->post(route('persons.create', $household), array_replace($person, ['full_name' => 'فرد ثانٍ']))
            ->assertSessionHasErrors('is_household_head');
        $this->get(route('households.show', $household))->assertOk()->assertSee($person['full_name']);
        $this->post(route('households.verify', $household), ['verification_status' => 'verified'])->assertForbidden();
        $row = $household->persons()->firstOrFail();
        $this->actingAs($this->account('registration'))->post(route('households.verify', $household), ['verification_status' => 'verified'])->assertSessionHasNoErrors();
        $this->post(route('persons.deactivate', [$household, $row]), ['reason' => 'تصحيح اختباري'])->assertSessionHasNoErrors();
        $this->assertSame('inactive', $row->fresh()->person_status);
        $this->assertSame('needs_review', $household->fresh()->verification_status);
    }

    public function test_delivery_retry_is_idempotent_and_receipts_are_preserved(): void
    {
        $event = DistributionEvent::orderBy('id')->firstOrFail();
        $record = $event->records()->where('status', 'not_received')->firstOrFail();
        $delivery = route('records.deliver', [$event, $record]);
        $this->actingAs($this->account('registration'))->post($delivery)->assertForbidden();
        $unassigned = User::factory()->create(['role_id' => Role::where('code', 'distribution')->value('id')]);
        $this->actingAs($unassigned)->get(route('distribution.show', $event))->assertForbidden();

        $this->actingAs($this->account('distribution'))->get(route('distribution.show', $event))
            ->assertOk()->assertDontSee('فرد تجريبي');
        $this->post($delivery)->assertSessionHasNoErrors();
        $this->post($delivery)->assertSessionHasNoErrors();
        $this->assertSame('delivered', $record->fresh()->status);
        $this->assertSame(2, $record->fresh()->units_received);
        $this->assertSame($record->receipt_reference, $record->fresh()->receipt_reference);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'distribution.delivered')->where('target_id', $record->id)->count());

        $this->actingAs($this->account('admin'))->post(route('records.cancel', [$event, $record]), ['reason' => 'تسوية اختبارية'])
            ->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $record->fresh()->status);
        $this->assertSame($record->receipt_reference, $record->fresh()->receipt_reference);
    }

    public function test_allocation_budget_and_selected_eligibility(): void
    {
        $campaign = AidCampaign::firstOrFail();
        $camp = Camp::where('camp_code', 'CMP-003')->firstOrFail();
        $staff = $this->account('distribution');
        $data = ['camp_id' => $camp->id, 'assigned_staff_id' => $staff->id, 'planned_households' => 2,
            'units_per_household' => 2, 'planned_units' => 99];
        $this->actingAs($this->account('admin'));
        $this->post(route('allocations.create', $campaign), $data)->assertSessionHasErrors('planned_units');
        $this->post(route('allocations.create', $campaign), array_replace($data, ['planned_units' => 4]))->assertSessionHasNoErrors();
        $allocation = $campaign->allocations()->where('camp_id', $camp->id)->firstOrFail();
        $this->post(route('events.create', $allocation), ['event_date' => today()->toDateString()])->assertSessionHasNoErrors();
        $event = $allocation->events()->firstOrFail();
        $url = route('events.state', $event);
        $this->post($url, ['status' => 'ongoing', 'confirmed' => 1, 'eligible_codes' => 'HH-01-001'])->assertSessionHasErrors('eligible_codes');
        $this->post($url, ['status' => 'ongoing', 'confirmed' => 1, 'eligible_codes' => 'HH-03-001 HH-03-002'])->assertSessionHasNoErrors();
        $this->assertSame(2, $event->records()->count());
        $this->post($url, ['status' => 'ongoing', 'confirmed' => 1])->assertSessionHasErrors('status');
    }

    public function test_reporting_and_complaint_access(): void
    {
        $complaint = Complaint::firstOrFail();
        $campaign = AidCampaign::firstOrFail();
        $this->actingAs($this->account('distribution'))->get(route('complaints.show', $complaint))->assertForbidden();
        $this->get(route('reports'))->assertForbidden();
        $registration = $this->account('registration');
        $this->actingAs($registration)->get(route('reports', ['campaign_id' => $campaign->id]))
            ->assertOk()->assertSee('57.1%');
        $csv = $this->get(route('reports', ['campaign_id' => $campaign->id, 'format' => 'csv']))->assertDownload('sanad-coverage.csv');
        $this->assertStringContainsString('CMP-001', $csv->streamedContent());
        $this->assertStringNotContainsString('أسرة تجريبية', $csv->streamedContent());
        $this->post(route('complaints.resolve', $complaint), ['status' => 'investigating', 'assigned_to_user_id' => $registration->id])
            ->assertSessionHasNoErrors();
        $this->post(route('complaints.resolve', $complaint), ['status' => 'resolved', 'assigned_to_user_id' => $registration->id, 'resolution' => 'تم التصحيح'])
            ->assertSessionHasNoErrors();
        $this->assertSame('resolved', $complaint->fresh()->status);
    }

    public function test_public_services_and_tracking_code_are_available_after_submission_only(): void
    {
        $this->get('/')->assertOk()->assertSee(route('associations.apply'))->assertSee('أسئلة شائعة');
        $this->get('/track')->assertOk()->assertDontSee('data-copy-tracking', false);
        $this->withSession(['tracking' => 'REQ-EXAMPLE'])->get('/track')->assertOk()
            ->assertSee('REQ-EXAMPLE')->assertSee('data-copy-tracking', false)->assertSee('نسخ الرمز');
    }

    public function test_dashboard_links_and_lists_follow_the_signed_in_role(): void
    {
        $camp = Camp::where('camp_code', 'CMP-001')->sole();
        $pending = route('camps.show', [$camp, 'verification' => 'pending']);
        $this->actingAs($this->account('admin'))->get('/dashboard')->assertOk()
            ->assertSee(route('reports.outstanding'))->assertSee($pending);
        $this->actingAs($this->account('representative'))->get('/dashboard')->assertOk()
            ->assertSee($pending)->assertDontSee(route('reports.outstanding'))->assertDontSee('CMP-002');
        $this->get($pending)->assertOk()->assertSee('HH-01-005')->assertDontSee('HH-01-001');

        [$assigned, $other] = DistributionEvent::with('allocation')->orderBy('id')->get();
        $other->allocation->update(['assigned_staff_id' => null]);
        $this->actingAs($this->account('distribution'))->get('/dashboard')->assertOk()
            ->assertSee(route('distribution.show', $assigned))->assertDontSee(route('distribution.show', $other))
            ->assertDontSee(route('reports.outstanding'))->assertSee('استلمت 4 من 7');
        $assigned->update(['status' => 'completed']);
        $this->get('/dashboard')->assertOk()->assertDontSee(route('distribution.show', $assigned))
            ->assertSee('لا توجد فعاليات جارية');
    }

    public function test_account_revocation_and_pages_render(): void
    {
        $admin = $this->account('admin');
        $camp = Camp::firstOrFail();
        $this->actingAs($admin);
        foreach (['dashboard', 'applications', 'camps', 'campaigns', 'distribution', 'users', 'reports', 'complaints', 'audit'] as $name) {
            $this->get(route($name))->assertOk();
        }
        $this->get(route('campaigns.show', AidCampaign::firstOrFail()))->assertOk();
        $this->get(route('assignments', $camp))->assertOk();
        $this->get(route('complaints.show', Complaint::firstOrFail()))->assertOk();

        $representative = $this->account('representative');
        $assignment = $camp->assignments()->firstOrFail();
        $this->post(route('assignments.end', [$camp, $assignment]))->assertSessionHasNoErrors();
        $this->actingAs($representative)->get(route('camps.show', $camp))->assertForbidden();
        $this->actingAs($admin)->post(route('users.state', $representative), ['status' => 'suspended'])->assertSessionHasNoErrors();
        $this->actingAs($representative->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_search_progress_and_printable_receipt_are_scoped(): void
    {
        $event = DistributionEvent::orderBy('id')->firstOrFail();
        $camp = $event->allocation->camp;
        $this->actingAs($this->account('representative'))
            ->get(route('camps.show', [$camp, 'code' => 'hh-01', 'verification' => 'needs_review']))
            ->assertOk()->assertSee('HH-01-005')->assertDontSee('HH-01-001');

        $record = $event->records()->where('status', 'delivered')->firstOrFail();
        $receipt = route('records.receipt', [$event, $record]);
        $this->get($receipt)->assertForbidden();
        $this->actingAs($this->account('distribution'))
            ->get(route('distribution.show', [$event, 'code' => '01-001']))
            ->assertOk()->assertSee('57.1%')->assertSee('HH-01-001')->assertDontSee('HH-01-002');
        $this->get($receipt)->assertOk()->assertSee($record->receipt_reference)
            ->assertSee('طباعة الإيصال')->assertDontSee($record->household->reference_name);
        $pending = $event->records()->where('status', 'not_received')->firstOrFail();
        $this->get(route('records.receipt', [$event, $pending]))->assertNotFound();
        $other = DistributionEvent::where('id', '!=', $event->id)->firstOrFail();
        $this->get(route('records.receipt', [$other, $record]))->assertNotFound();
        $event->allocation->update(['assigned_staff_id' => null]);
        $this->get($receipt)->assertForbidden();
    }
}
