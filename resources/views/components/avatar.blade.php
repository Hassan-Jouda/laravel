@props(['user'])
@if($user->avatar_path && !session('ui.saver'))
    <img class="avatar" src="{{ route('profile.avatar', $user->id) }}" alt="" loading="lazy" width="44" height="44">
@else
    <span class="avatar" aria-hidden="true">{{ mb_substr($user->full_name, 0, 1) }}</span>
@endif
