<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\Camp;
use App\Models\Household;
use App\Models\Message;
use App\Models\Role;
use App\Models\User;
use App\Support\ChatDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkspaceTest extends TestCase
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
        return User::where('email', $role.'@sanad.test')->sole();
    }

    private function manager(): User
    {
        $association = Association::create([
            'name' => 'جمعية التعاون', 'registration_number' => 'A123',
            'office_address' => 'مكتب الجمعية', 'status' => 'approved',
        ]);

        return $association->users()->create([
            'role_id' => Role::where('code', 'association_manager')->value('id'),
            'full_name' => 'حساب الجمعية', 'email' => 'manager@example.test',
            'password' => 'SamplePassword123!', 'status' => 'active',
        ]);
    }

    public function test_support_account_must_rotate_password_and_can_only_use_conversations_and_profile(): void
    {
        $email = 'support@sanad.local';
        $this->assertSame(0, Artisan::call('sanad:support', compact('email')));
        preg_match('/Temporary password: (\w+)/', Artisan::output(), $match);
        $this->post('/login/association', ['email' => $email, 'password' => $match[1]])->assertRedirect(route('dashboard'));
        $this->get('/messages')->assertRedirect(route('profile.password'));
        $this->get('/profile/password')->assertOk();
        $this->put('/profile/password', ['current_password' => $match[1], 'password' => 'OtherPassword1234!',
            'password_confirmation' => 'OtherPassword1234!'])->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertRedirect(route('messages'));
        $this->get('/messages')->assertOk()->assertSee('مدير النظام');
        $this->get('/profile')->assertOk();
        foreach (['camps', 'reports', 'complaints', 'urgent', 'users', 'association', 'distribution'] as $path) {
            $this->get('/'.$path)->assertForbidden();
        }
        $support = User::where('email', $email)->sole();
        $this->actingAs($this->account('distribution'))->post('/messages/'.$support->id, ['body' => 'أحتاج إلى مساعدة'])->assertRedirect();
        $this->actingAs($support)->get('/messages/'.$this->account('distribution')->id)->assertOk()->assertSee('أحتاج إلى مساعدة');
    }

    public function test_private_messages_are_encrypted_scoped_read_and_revoked_when_assignment_ends(): void
    {
        $manager = $this->manager();
        $rep = $this->account('representative');
        $admin = $this->account('admin');
        $text = 'موعد التنسيق <b>غدًا</b>';
        $this->actingAs($manager)->get('/messages?q='.urlencode('الأمل'))->assertOk()->assertSee($rep->full_name);
        $this->post('/messages/'.$rep->id, ['body' => $text, 'sender_id' => $admin->id])->assertRedirect();
        $message = Message::sole();
        $this->assertNotSame($text, $message->getRawOriginal('body'));
        $this->assertSame($manager->id, $message->sender_id);
        $this->actingAs($admin)->get('/messages/'.$rep->id)->assertOk()->assertDontSee($text);
        $this->actingAs($rep)->get('/messages')->assertOk()->assertSee($manager->association->name);
        $this->assertSame(1, ChatDirectory::unread());
        $this->getJson('/messages/unread')->assertOk()->assertJsonPath('unread', 1);
        $this->get('/messages/'.$manager->id)->assertOk()->assertSee($text)->assertDontSee($text, false);
        $this->postJson('/messages/'.$manager->id.'/refresh', ['after' => 0])->assertOk()
            ->assertJsonPath('unread', 1)->assertJsonPath('messages.0.body', $text)
            ->assertJsonPath('messages.0.mine', false)->assertJsonMissingPath('html');
        $this->postJson('/messages/'.$manager->id.'/refresh', ['seen' => [$message->id], 'after' => $message->id])
            ->assertOk()->assertJsonPath('unread', 0);
        $this->assertNotNull($message->fresh()->read_at);
        $this->getJson('/messages/unread')->assertOk()->assertJsonPath('unread', 0);
        $this->post('/messages/'.$manager->id, ['body' => 'تم التأكيد'])->assertRedirect();
        $this->post('/messages/'.$admin->id, ['body' => 'رسالة إدارية'])->assertRedirect();
        $this->post('/messages/'.$rep->id, ['body' => 'ممنوع'])->assertNotFound();
        $this->post('/messages/'.$this->account('registration')->id, ['body' => 'ممنوع'])->assertNotFound();
        $rep->assignments()->update(['status' => 'ended']);
        $this->get('/messages/'.$manager->id)->assertNotFound();
        $this->actingAs($manager)->post('/messages/'.$rep->id, ['body' => 'ممنوع'])->assertNotFound();
        $this->get('/profile/'.$rep->id)->assertNotFound();
    }

    public function test_profile_and_private_avatar_can_be_changed_and_removed(): void
    {
        Storage::fake('local');
        $rep = $this->account('representative');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7k0AAAAASUVORK5CYII=');
        $this->actingAs($rep)->put('/profile', [
            'full_name' => 'مستخدم تجريبي', 'bio' => 'تنسيق المتابعة', 'phone' => '0591234567', 'job_title' => 'منسق',
            'avatar' => UploadedFile::fake()->createWithContent('photo.png', $png),
            'role_id' => $this->account('admin')->role_id,
        ])->assertSessionHasNoErrors();
        $path = $rep->refresh()->avatar_path;
        $this->assertSame('representative', $rep->role->code);
        $this->assertNotSame($png, Storage::disk('local')->get($path));
        $this->get('/profile')->assertOk();
        $this->get('/avatars/'.$rep->id)->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($png);
        $this->post('/language/en')->assertRedirect('/profile');
        $this->actingAs($this->manager())->get('/profile/'.$rep->id)->assertOk()->assertSee('تنسيق المتابعة')
            ->assertDontSee('0591234567')->assertDontSee($rep->email);
        $this->actingAs($this->account('distribution'))->get('/avatars/'.$rep->id)->assertNotFound();
        $this->actingAs($rep)->put('/profile', ['full_name' => $rep->full_name,
            'avatar' => UploadedFile::fake()->createWithContent('file.svg', '<svg></svg>')])->assertSessionHasErrors('avatar');
        $this->put('/profile', ['full_name' => $rep->full_name, 'remove_avatar' => 1])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($path);
    }

    public function test_registry_lookup_and_urgent_follow_up_are_scoped_and_do_not_store_raw_id(): void
    {
        $rep = $this->account('representative');
        $camp = Camp::where('camp_code', 'CMP-001')->sole();
        $this->actingAs($rep)->post(route('households.create', $camp), [
            'reference_name' => 'أحمد محمود', 'shelter_code' => 'ST-999', 'declared_size' => 3,
            'identity_number' => '١٢٣٤٥٦٧٨٩', 'urgent_need' => 'both',
        ])->assertSessionHasNoErrors();
        $family = Household::latest('id')->firstOrFail();
        $this->assertStringNotContainsString('123456789', json_encode($family->getAttributes()));
        foreach (['احمد محمود', '123456789', '١٢٣٤٥٦٧٨٩', $family->household_code] as $lookup) {
            $this->post('/registry/search', compact('lookup'))->assertOk()->assertSee($family->household_code)
                ->assertDontSee('123456789');
        }
        $this->post('/registry/search', ['lookup' => 'فرد تجريبي 1'])->assertOk()->assertSee('HH-01-001')->assertDontSee('HH-02-001');
        $this->get('/urgent?need=medical')->assertOk()->assertSee($family->household_code);
        $this->get('/urgent?need=shelter')->assertOk()->assertSee($family->household_code);
        $this->patch(route('households.need', $family), ['urgent_need' => ''])->assertSessionHasNoErrors();
        $this->get('/urgent')->assertOk()->assertDontSee($family->household_code);
        $this->assertSame('unverified', $family->fresh()->verification_status);
        $this->actingAs($this->manager())->post('/registry/search', ['lookup' => '123456789'])->assertForbidden();
        $this->get('/urgent')->assertForbidden();
    }

    public function test_public_pages_are_available_without_login(): void
    {
        $this->get('/about')->assertOk()->assertSee('عن سند')->assertSee('data-theme-toggle', false);
        $this->get('/faq')->assertOk()->assertSee('data-faq-search', false);
        $this->get('/messages')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_identifier_is_never_flashed_and_can_be_removed_without_changing_the_name(): void
    {
        $this->actingAs($this->account('registration'));
        $household = Household::firstOrFail();
        $url = route('households.update', $household);
        $fields = $household->only(['reference_name', 'shelter_code', 'declared_size']);
        $lookup = '987123456';
        $this->put($url, ['identity_number' => $lookup])->assertSessionHasErrors('reference_name')
            ->assertSessionMissing('_old_input.identity_number');
        $this->put($url, $fields + ['identity_number' => $lookup])->assertSessionHasNoErrors();
        $this->get(route('households.show', $household))->assertOk()->assertDontSee($lookup)->assertSee('حذف البصمة');
        $this->put($url, $fields + ['identity_number' => ''])->assertSessionHasNoErrors();
        $this->post('/registry/search', compact('lookup'))->assertOk()->assertSee($household->household_code);
        $this->put($url, $fields + ['forget_identity' => 1])->assertSessionHasNoErrors();
        $this->post('/registry/search', compact('lookup'))->assertOk()->assertDontSee($household->household_code);
    }

    public function test_workspace_switching_filters_associations_and_keeps_dashboard_counts_scoped(): void
    {
        $manager = $this->manager();
        $other = Association::create(['name' => 'جمعية ثانية', 'registration_number' => 'B456',
            'office_address' => 'عنوان آخر', 'status' => 'pending']);
        $this->actingAs($this->account('admin'))->get(route('admin.associations', ['association_id' => $manager->association_id]))
            ->assertOk()->assertSee('A123')->assertDontSee($other->registration_number);
        $this->get('/dashboard')->assertOk()->assertViewHas('stats', fn ($stats) => array_column($stats, 1) === [50, 50, 16, 0]);
        $this->actingAs($this->account('representative'))->get('/dashboard')->assertOk()
            ->assertViewHas('stats', fn ($stats) => array_column($stats, 1) === [8, 8, 8, 0])->assertDontSee($other->name);
    }
}
