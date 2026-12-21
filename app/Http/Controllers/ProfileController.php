<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Access;
use App\Support\ChatDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProfileController extends Controller
{
    private function visibleUser(int $id): User
    {
        if ($id === auth()->id()) {
            return auth()->user();
        }

        return Access::role() === 'admin' ? User::findOrFail($id) : ChatDirectory::contact($id);
    }

    public function show(?int $id = null)
    {
        $profile = $this->visibleUser($id ?? auth()->id());
        $own = $profile->id === auth()->id();
        $canChat = ! $own && ChatDirectory::contacts()->whereKey($profile->id)->exists();

        return view('profile', compact('profile', 'own', 'canChat'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => ['nullable', 'string', 'regex:/^[+\d ()-]{7,25}$/u'],
            'job_title' => 'nullable|string|max:90',
            'bio' => 'nullable|string|max:400',
            'avatar' => 'nullable|file|image|mimes:jpeg,jpg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096',
            'remove_avatar' => 'nullable|boolean|prohibits:avatar',
        ], [
            'avatar.max' => __('حجم الصورة يتجاوز ٢ ميغابايت.'),
            'avatar.dimensions' => __('اختر صورة لا تتجاوز 4096 بكسل في العرض والارتفاع.'),
            'remove_avatar.prohibits' => __('اختر رفع صورة أو حذف الصورة الحالية فقط.'),
        ]);
        $disk = Storage::disk('local');
        $path = null;
        if ($request->hasFile('avatar')) {
            $path = 'avatars/'.Str::uuid().'.'.$request->file('avatar')->extension();
            Access::require($disk->put($path, encrypt($request->file('avatar')->get())), 'avatar', __('تعذّر حفظ الصورة.'));
        }
        unset($data['remove_avatar'], $data['avatar']);
        try {
            $old = DB::transaction(function () use ($data, $path, $request) {
                $user = User::lockForUpdate()->findOrFail(auth()->id());
                $old = null;
                if ($path || $request->boolean('remove_avatar')) {
                    $old = $user->avatar_path;
                    $data['avatar_path'] = $path;
                }
                $user->update($data);
                Access::audit('profile.updated', 'user', $user->id);

                return $old;
            });
        } catch (Throwable $error) {
            if ($path) {
                $disk->delete($path);
            }
            throw $error;
        }
        if ($old) {
            $disk->delete($old);
        }

        return redirect()->route('profile')->with('success', __('حُفظ ملفك الشخصي.'));
    }

    public function avatar(int $id)
    {
        $path = $this->visibleUser($id)->avatar_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $image = decrypt(Storage::disk('local')->get($path));
        $type = getimagesizefromstring($image)['mime'] ?? null;
        abort_unless(in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response($image)->header('Content-Type', $type);
    }
}
