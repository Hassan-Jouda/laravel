<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Camp;
use App\Models\CampRegistrationRequest;
use App\Models\Household;
use App\Models\Person;
use App\Support\Access;
use App\Support\RegistryLookup;
use App\Support\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RegistryController extends Controller
{
    public function search(Request $request)
    {
        Access::only('admin', 'registration', 'representative');
        $data = $request->validate(['lookup' => 'required|string|min:2|max:150', 'camp_id' => 'nullable|integer']);
        $term = RegistryLookup::digits($data['lookup']);
        $name = RegistryLookup::name($term);
        $camps = Access::camps()->when(isset($data['camp_id']), fn ($q) => $q->whereKey($data['camp_id']));
        $matches = Household::select('id')->where('name_lookup', $name)
            ->unionAll(Person::select('household_id')->where('name_lookup', $name)
                ->where('person_status', 'active')->where('is_household_head', true));
        if (preg_match('/^[0-9]{9}$/D', $term)) {
            $matches->unionAll(Household::select('id')->where('identity_lookup', RegistryLookup::identity($term)));
        }
        if (preg_match('/^[A-Z0-9-]+$/iD', $term) && ! ctype_digit($term)) {
            $matches->unionAll(Household::select('id')->matchingCode($term));
        }
        $items = Household::select('id','camp_id','household_code','reference_name','verification_status','urgent_need')
            ->with('camp:id,name')->whereIn('id', $matches)->whereIn('camp_id', $camps->select('id'))
            ->orderBy('id')->limit(51)->get();

        return view('family-list', ['items' => $items, 'urgent' => false]);
    }

    public function urgent(Request $request)
    {
        Access::only('admin', 'registration', 'representative');
        $data = $request->validate(['need' => 'nullable|in:medical,shelter', 'camp_id' => 'nullable|integer']);
        $items = Household::with('camp:id,name')->whereIn('camp_id', Access::camps()->select('id'))
            ->whereNotNull('urgent_need')
            ->when(isset($data['need']), fn ($q) => $q->whereIn('urgent_need', [$data['need'], 'both']))
            ->when(isset($data['camp_id']), fn ($q) => $q->where('camp_id', $data['camp_id']))
            ->orderBy('id')->paginate(20)->withQueryString();

        return view('family-list', ['items' => $items, 'urgent' => true, 'campFilters' => Access::camps()->orderBy('name')->pluck('name', 'id')]);
    }

    public function need(Request $request, Household $household)
    {
        $this->householdScope($household);
        $data = $request->validate(['urgent_need' => ['present', 'nullable', Rule::in(array_keys(Household::NEEDS))]]);
        DB::transaction(function () use ($household, $data) {
            $row = Household::lockForUpdate()->findOrFail($household->id);
            $this->householdScope($row);
            Access::require($row->camp->status === 'active', 'urgent_need', __('المخيم غير نشط.'));
            $row->update($data);
            Access::audit('household.need_updated', 'household', $row->id);
        });

        return back()->with('success', __('تم تحديث حالة الاحتياج.'));
    }

    public function applications(Request $request)
    {
        Access::only('admin', 'registration');
        $items = CampRegistrationRequest::with('area')->when($request->filled('status'),
            fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()->orderByDesc('id')->paginate(15)->withQueryString();

        return view('applications', compact('items'));
    }

    public function application(CampRegistrationRequest $application)
    {
        Access::only('admin', 'registration');
        $similar = Camp::where('area_id', $application->area_id)->where('name', $application->camp_name)->count()
            + CampRegistrationRequest::where('area_id', $application->area_id)
                ->where('camp_name', $application->camp_name)->where('id', '!=', $application->id)
                ->whereIn('status', ['pending', 'under_review', 'needs_info'])->count();

        return view('application', compact('application', 'similar'));
    }

    public function review(Request $request, CampRegistrationRequest $application)
    {
        Access::only('admin', 'registration');
        $data = $request->validate([
            'status' => 'required|in:under_review,needs_info,approved,rejected',
            'review_notes' => 'required|string|max:1500',
            'confirmed' => 'accepted_if:status,approved',
        ]);
        DB::transaction(function () use ($application, $data) {
            $row = CampRegistrationRequest::lockForUpdate()->findOrFail($application->id);
            $transitions = [
                'pending' => ['under_review', 'needs_info', 'approved', 'rejected'],
                'under_review' => ['needs_info', 'approved', 'rejected'],
                'needs_info' => ['under_review', 'approved', 'rejected'],
            ];
            Access::require(in_array($data['status'], $transitions[$row->status] ?? [], true),
                'status', __('هذا القرار غير متاح في حالة الطلب الحالية.'));
            $row->update([
                'status' => $data['status'], 'review_notes' => $data['review_notes'],
                'reviewed_by_id' => auth()->id(), 'reviewed_at' => now(),
            ]);
            if ($row->status === 'approved') {
                $camp = Camp::create($row->only('area_id', 'street', 'address_description', 'estimated_households', 'estimated_residents') + [
                    'camp_code' => Access::code('CMP'), 'name' => $row->camp_name,
                    'source_request_id' => $row->id, 'status' => 'active', 'created_by_user_id' => auth()->id(),
                ]);
                Access::audit('camp.created', 'camp', $camp->id);
            }
            Access::audit('application.'.$row->status, 'application', $row->id);
        }, 3);

        return back()->with('success', __('تم حفظ قرار المراجعة.'));
    }

    public function camps(Request $request)
    {
        Access::only('admin', 'registration', 'representative');
        $items = Access::camps()->select('id','name','camp_code','area_id','status','estimated_households')->with('area:id,name')->withCount('households')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = mb_substr($request->string('q')->toString(), 0, 150);
                $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('camp_code', $term));
            })
            ->when($request->filled('area_id'), fn ($q) => $q->where('area_id', $request->integer('area_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()->orderByDesc('id')->paginate(15)->withQueryString();
        $areas = Area::orderBy('name')->pluck('name', 'id');

        return view('camps', compact('items', 'areas'));
    }

    public function camp(Request $request, Camp $camp)
    {
        Access::only('admin', 'registration', 'representative');
        Access::camp($camp);
        $camp->load('area:id,name')->loadCount('households');
        $persons = Person::where('person_status', 'active')->whereIn('household_id', $camp->households()->select('id'))->count();
        $items = $camp->households()->select('id','reference_name','household_code','declared_size','verification_status','urgent_need')->withCount(['persons' => fn ($q) => $q->where('person_status', 'active')])
            ->when($request->filled('code'), fn ($q) => $q->matchingCode($request->string('code')->toString()))
            ->when($request->filled('verification'), fn ($q) => $request->input('verification') === 'pending'
                ? $q->where('verification_status', '!=', 'verified')
                : $q->where('verification_status', $request->string('verification')->toString()))
            ->latest('id')->paginate(15)->withQueryString();
        $addressOptions = Access::role() === 'representative' ? [] : Area::gazaAddressOptions();

        return view('camp', compact('camp', 'items', 'persons', 'addressOptions'));
    }

    public function updateCamp(Request $request, Camp $camp)
    {
        Access::only('admin', 'registration');
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'area_id' => ['required', 'integer', Rule::in(Area::gazaLocalities()->pluck('id')->push($camp->area_id)->all())],
            'street' => 'nullable|string|max:150',
            'address_description' => 'required|string|max:500', 'status' => 'required|in:active,inactive,closed',
            'estimated_households' => 'required|integer|min:0|max:1000000',
            'estimated_residents' => 'required|integer|min:0|max:1000000',
        ]);
        DB::transaction(function () use ($camp, $data) {
            $camp = Camp::lockForUpdate()->findOrFail($camp->id);
            Access::require($camp->status !== 'closed' || $data['status'] === 'closed', 'status', __('المخيم المغلق لا يعاد فتحه.'));
            $camp->update($data);
            Access::audit('camp.updated', 'camp', $camp->id);
        }, 3);

        return back()->with('success', __('تم تحديث المخيم.'));
    }

    public function addHousehold(Request $request, Camp $camp)
    {
        Access::only('admin', 'registration', 'representative');
        Access::camp($camp);
        $data = $this->householdData($request);
        $household = DB::transaction(function () use ($camp, $data, $request) {
            $camp = Camp::lockForUpdate()->findOrFail($camp->id);
            Access::camp($camp);
            Access::require($camp->status === 'active', 'shelter_code', __('التسجيل متاح في المخيمات النشطة.'));
            return Submission::record($request, $camp->id, 'household.created', 'household', $data, function () use ($camp, $data) {
                Access::require(! $camp->households()->withTrashed()->where('shelter_token', $data['shelter_token'])->exists(),
                    'shelter_code', __('يوجد سجل أسرة بالرمز نفسه في هذا المخيم.'));
                return $camp->households()->create($data + [
                    'household_code' => Access::code('HH'), 'registered_by_user_id' => auth()->id(),
                    'registered_at' => now(), 'verification_status' => 'unverified',
                ])->id;
            });
        }, 3);

        if ($request->header('X-Sanad-Form') === 'confirm') {
            $request->session()->flash('success', __('تم تسجيل الأسرة.'));
            return response()->json(['confirmed' => true, 'next' => route('households.show', $household, false)]);
        }

        return redirect()->route('households.show', $household)->with('success', __('تم تسجيل الأسرة.'));
    }

    private function householdData(Request $request): array
    {
        if (is_string($request->input('identity_number'))) {
            $request->merge(['identity_number' => RegistryLookup::digits($request->input('identity_number'))]);
        }
        $data = $request->validate([
            'reference_name' => 'required|string|max:150',
            'shelter_code' => 'required|string|max:40',
            'declared_size' => 'required|integer|min:1|max:100',
            'identity_number' => ['nullable', 'string', 'regex:/^[0-9]{9}$/D'],
            'forget_identity' => 'nullable|boolean|prohibits:identity_number',
            'urgent_need' => ['nullable', Rule::in(array_keys(Household::NEEDS))],
        ], ['identity_number.regex' => __('أدخل رقم الهوية من ٩ أرقام أو اتركه فارغًا.')]);
        if (isset($data['identity_number'])) {
            $data['identity_lookup'] = RegistryLookup::identity($data['identity_number']);
        } elseif ($request->boolean('forget_identity')) {
            $data['identity_lookup'] = null;
        }
        unset($data['identity_number'], $data['forget_identity']);

        return $data + ['shelter_token' => Access::fingerprint($data['shelter_code'])];
    }

    private function householdScope(Household $household): void
    {
        Access::only('admin', 'registration', 'representative');
        Access::camp($household->camp);
    }

    public function household(Household $household)
    {
        $this->householdScope($household);
        $persons = $household->persons()->orderByDesc('is_household_head')->orderBy('id')->paginate(15, ['*'], 'persons');
        $records = $household->distributionRecords()->with('event.allocation.campaign')->latest()->orderByDesc('id')->paginate(10, ['*'], 'records');

        return view('household', compact('household', 'persons', 'records'));
    }

    public function updateHousehold(Request $request, Household $household)
    {
        $this->householdScope($household);
        $data = $this->householdData($request);
        $revision = $request->validate(['revision' => 'sometimes|required|string|size:64'])['revision'] ?? null;
        DB::transaction(function () use ($household, $data, $revision) {
            $camp = Camp::lockForUpdate()->findOrFail($household->camp_id);
            Access::camp($camp);
            Access::require($camp->status === 'active', 'shelter_code', __('هذا المخيم غير نشط.'));
            $household = $camp->households()->lockForUpdate()->findOrFail($household->id);
            Access::require($revision === null || hash_equals($household->revision(), $revision), 'revision',
                app()->isLocale('ar') ? 'تغيّر سجل الأسرة. أعد تحميل الصفحة وراجع التعديلات قبل الحفظ.' : 'This household changed. Reload and review it before saving.');
            Access::require(! $camp->households()->withTrashed()->where('shelter_token', $data['shelter_token'])
                ->where('id', '!=', $household->id)->exists(), 'shelter_code', __('رمز المأوى مسجل لأسرة أخرى.'));
            $household->update($data + ['verification_status' => 'needs_review']);
            Access::audit('household.updated', 'household', $household->id);
        }, 3);

        return back()->with('success', __('تم تحديث الأسرة وإحالتها للتحقق.'));
    }

    public function verify(Request $request, Household $household)
    {
        $this->householdScope($household);
        Access::only('admin', 'registration');
        $data = $request->validate(['verification_status' => 'required|in:verified,needs_review']);
        DB::transaction(function () use ($household, $data) {
            $household = Household::lockForUpdate()->findOrFail($household->id);
            $household->update($data);
            Access::audit('household.'.$data['verification_status'], 'household', $household->id);
        }, 3);

        return back()->with('success', __('تم حفظ حالة التحقق.'));
    }

    public function savePerson(Request $request, Household $household, ?Person $person = null)
    {
        $this->householdScope($household);
        abort_if($person && $person->household_id !== $household->id, 404);
        $data = $request->validate([
            'full_name' => 'required|string|max:150', 'birth_year' => 'nullable|integer|min:1900|max:'.now()->year,
            'gender' => ['nullable', Rule::in(['male', 'female', 'undisclosed'])],
            'is_household_head' => 'nullable|boolean', 'reason' => 'required|string|max:500',
        ]);
        $birth=!$person && $request->boolean('birth');
        $reason = $data['reason'];
        unset($data['reason']);
        DB::transaction(function () use ($household, $person, $data, $reason,$birth) {
            $household = Household::lockForUpdate()->findOrFail($household->id);
            $this->householdScope($household);
            Access::require($household->camp->status === 'active', 'full_name', __('هذا المخيم غير نشط.'));
            $person = $person ? $household->persons()->lockForUpdate()->findOrFail($person->id) : null;
            Access::require(! $person || $person->person_status === 'active', 'full_name', __('الفرد غير نشط.'));
            $head = (bool) ($data['is_household_head'] ?? false);
            $token = Access::fingerprint($data['full_name'].'|'.($data['birth_year'] ?? ''));
            $others = $household->persons()->withTrashed()->when($person, fn ($q) => $q->where('id', '!=', $person->id));
            Access::require(! (clone $others)->where('name_token', $token)->exists(), 'full_name', __('يوجد فرد مشابه ضمن هذه الأسرة.'));
            Access::require(! $head || ! $others->where('head_slot', 1)->exists(), 'is_household_head', __('للأسرة ممثل نشط بالفعل.'));
            $data = array_merge($data, ['is_household_head' => $head, 'head_slot' => $head ? 1 : null,
                'name_token' => $token, 'person_status' => 'active']);
            if ($person) {
                $person->update($data);
            } else {
                $person = $household->persons()->create($data);
            }
            if ($household->verification_status === 'verified') {
                $household->update(['verification_status' => 'needs_review']);
            }
            if ($birth) {
                Access::require($household->declared_size<100 && !empty($data['birth_year']),'birth_year',__('راجع سنة الميلاد وعدد أفراد الأسرة.'));
                $household->increment('declared_size');
                Access::audit('family.birth','household',$household->id);
            }
            Access::audit('person.saved', 'person', $person->id, ['reason_encrypted' => encrypt($reason)]);
        }, 3);

        return back()->with('success', __('تم حفظ بيانات الفرد.'));
    }

    public function deactivatePerson(Request $request, Household $household, Person $person)
    {
        $this->householdScope($household);
        Access::only('admin', 'registration');
        abort_unless($person->household_id === $household->id, 404);
        $data = $request->validate(['reason' => 'required|string|max:500','death'=>'sometimes|boolean']);
        DB::transaction(function () use ($household, $person, $data) {
            $household = Household::lockForUpdate()->findOrFail($household->id);
            $person = $household->persons()->lockForUpdate()->findOrFail($person->id);
            Access::require($person->person_status === 'active', 'reason', __('الفرد غير نشط بالفعل.'));
            $person->update(['person_status' => 'inactive', 'head_slot' => null, 'is_household_head' => false]);
            $household->update(['verification_status' => 'needs_review']);
            if(!empty($data['death'])){
                Access::require($household->declared_size>1,'death',__('تحتاج حالة آخر فرد إلى مراجعة إدارية.'));
                $household->decrement('declared_size');
                Access::audit('family.death','household',$household->id);
            }
            Access::audit('person.deactivated', 'person', $person->id, ['reason_encrypted' => encrypt($data['reason'])]);
        }, 3);

        return back()->with('success', __('تم تعطيل الفرد مع حفظ تاريخه.'));
    }
}
