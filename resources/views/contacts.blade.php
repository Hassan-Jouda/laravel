<div data-contacts>
        @forelse($contacts as $peer)
            <div class="contact-row">
                <a class="profile-link" href="{{ route('profile', $peer->id) }}" aria-label="{{ __('ملف') }} {{ $peer->full_name }}"><x-avatar :user="$peer"/></a>
                <a class="contact-main" href="{{ route('messages.show', $peer->id) }}">
                    <strong>{{ $peer->full_name }}</strong>
                    <small>{{ __($peer->role->title_ar) }} @if($peer->association) · {{ $peer->association->name }} @endif
                        @foreach($peer->assignments as $assignment) · {{ $assignment->camp->name }} @endforeach
                    </small>
                </a>
                @if($peer->unread)<span class="counter" aria-label="{{ $peer->unread }} {{ __('غير مقروءة') }}">{{ $peer->unread }}</span>@endif
                <a href="{{ route('messages.show', $peer->id) }}" class="button ghost small">{{ __('مراسلة') }} <x-icon name="arrow"/></a>
            </div>
        @empty<p class="empty">{{ __('لا توجد جهات اتصال مطابقة.') }}</p>@endforelse
        <x-pager :items="$contacts"/>
    </div>
