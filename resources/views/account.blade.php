<x-layout title="My account">
    <div class="wrap narrow page stack">
        <h1>My account</h1>
        <p class="notice">{{ auth()->user()->email }}</p>
        @can('studio')<a class="button" href="{{ url('studio') }}">Photographer studio →</a>@else
        <a href="{{ route('saved') }}">Saved shoots →</a><a href="{{ url('bookings') }}">My bookings →</a>@endcan
        <form class="stack panel" method="post" action="{{ route('profile') }}">@csrf @method('patch')
            <x-field name="name" label="Full name" :value="auth()->user()->name" required />
            <x-field name="phone" label="Mobile number" type="tel" :value="auth()->user()->phone" />
            <button>Update profile</button>
        </form>
        @if(!auth()->user()->google_id)<form method="post" action="{{ route('google') }}">@csrf<button class="pill">Connect Google with this email</button></form>@endif
        <a href="{{ route('signout') }}">Sign out</a>
    </div>
</x-layout>