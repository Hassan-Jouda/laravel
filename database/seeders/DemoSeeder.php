<?php

namespace Database\Seeders;

use App\Models\AidCampaign;
use App\Models\AidType;
use App\Models\Area;
use App\Models\Camp;
use App\Models\CampRegistrationRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\Access;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(config('sanad.demo'), 403);
        DB::transaction(function () {
            if (User::where('email', 'admin@sanad.test')->exists()) {
                return;
            }

            $users = [];
            foreach (Role::whereIn('code', ['admin', 'registration', 'representative', 'distribution'])->get() as $role) {
                $users[$role->code] = User::create([
                    'role_id' => $role->id, 'full_name' => $role->title_ar.' التجريبي',
                    'email' => $role->code.'@sanad.test', 'password' => 'Sanad-Demo-2026!', 'status' => 'active',
                ]);
            }
            $admin = $users['admin'];
            $areas = collect(['المنطقة التجريبية الشمالية', 'المنطقة التجريبية الوسطى', 'المنطقة التجريبية الجنوبية'])
                ->map(fn ($name) => Area::firstOrCreate(['name' => $name], ['area_type' => 'governorate']));
            $camps = [];
            foreach (['الأمل', 'الندى', 'الوفاق', 'الكرامة'] as $i => $label) {
                $application = CampRegistrationRequest::create([
                    'applicant_name' => 'مقدم طلب وهمي', 'applicant_phone' => '0000000000',
                    'applicant_relation' => 'مندوب مفوض', 'tracking_code' => Access::code('REQ'),
                    'camp_name' => 'مخيم '.$label.' التجريبي', 'area_id' => $areas[$i % 3]->id,
                    'address_description' => 'موقع وصفي وهمي', 'estimated_households' => 18 + $i * 6,
                    'estimated_residents' => 80 + $i * 11, 'status' => 'approved',
                    'reviewed_by_id' => $admin->id, 'reviewed_at' => now(), 'review_notes' => 'سجل تجريبي',
                ]);
                $camp = Camp::create($application->only('area_id', 'estimated_households', 'estimated_residents', 'address_description') + [
                    'camp_code' => sprintf('CMP-%03d', $i + 1), 'name' => $application->camp_name,
                    'source_request_id' => $application->id, 'status' => 'active', 'created_by_user_id' => $admin->id,
                ]);
                $camps[] = $camp;
                for ($j = 1; $j <= 8 + $i * 3; $j++) {
                    $shelter = 'T-'.str_pad((string) $j, 2, '0', STR_PAD_LEFT);
                    $household = $camp->households()->create([
                        'household_code' => sprintf('HH-%02d-%03d', $i + 1, $j), 'declared_size' => 2 + $j % 5,
                        'reference_name' => 'أسرة تجريبية '.$j, 'shelter_code' => $shelter, 'shelter_token' => Access::fingerprint($shelter),
                        'registered_at' => now(), 'registered_by_user_id' => $admin->id,
                        'verification_status' => $j % 5 === 0 ? 'needs_review' : 'verified',
                    ]);
                    $name = 'فرد تجريبي '.$j;
                    $household->persons()->create([
                        'full_name' => $name, 'name_token' => Access::fingerprint($name.'|1990'),
                        'birth_year' => 1990, 'person_status' => 'active', 'is_household_head' => true, 'head_slot' => 1,
                    ]);
                }
            }
            $camps[0]->assignments()->create(['user_id' => $users['representative']->id,
                'assignment_type' => 'primary', 'status' => 'active', 'assigned_at' => today()]);

            foreach (['الربيع' => 'pending', 'التعاون' => 'under_review', 'السلام' => 'needs_info'] as $label => $status) {
                CampRegistrationRequest::create([
                    'applicant_name' => 'مقدم طلب وهمي', 'applicant_phone' => '0000000000',
                    'applicant_relation' => 'عضو لجنة المخيم', 'tracking_code' => Access::code('REQ'),
                    'camp_name' => 'مخيم '.$label.' التجريبي', 'area_id' => $areas[0]->id,
                    'address_description' => 'وصف افتراضي للموقع', 'estimated_households' => 29,
                    'estimated_residents' => 117, 'status' => $status,
                ]);
            }
            $type = AidType::firstOrCreate(['code' => 'FOOD'], ['name' => 'طرود غذائية', 'unit' => 'طرد']);
            $campaign = AidCampaign::create([
                'title' => 'حملة الطرود الغذائية التجريبية', 'aid_type_id' => $type->id,
                'planned_start' => today()->subDays(5), 'planned_end' => today()->addDays(20),
                'eligibility_notes' => 'الأسر المسجلة التي أكملت التحقق.', 'unit_budget' => 100,
                'status' => 'active', 'created_by_user_id' => $admin->id,
            ]);
            foreach (array_slice($camps, 0, 2) as $camp) {
                $allocation = $campaign->allocations()->create([
                    'camp_id' => $camp->id, 'planned_households' => 12, 'planned_units' => 24,
                    'units_per_household' => 2, 'status' => 'approved', 'assigned_staff_id' => $users['distribution']->id,
                ]);
                $event = $allocation->events()->create(['event_date' => today(), 'status' => 'ongoing', 'created_by_user_id' => $admin->id]);
                foreach ($camp->households()->where('verification_status', 'verified')->get() as $i => $household) {
                    $event->records()->create([
                        'household_id' => $household->id, 'units_received' => $i < 4 ? 2 : 0,
                        'receipt_reference' => Access::code('RC'), 'received_at' => $i < 4 ? now() : null,
                        'status' => $i < 4 ? 'delivered' : 'not_received', 'recorded_by_user_id' => $users['distribution']->id,
                    ]);
                }
            }
            $camps[0]->complaints()->create([
                'category' => 'correction', 'description' => 'شكوى تدريبية لمراجعة العدد المصرّح به.',
                'status' => 'open', 'created_by_user_id' => $users['representative']->id,
            ]);
        });
    }
}
