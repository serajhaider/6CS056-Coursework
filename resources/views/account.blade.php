<x-layout title="My account">
    <div class="wrap journal inner-journal">
        <section>
            <h1>My account</h1>
            <div class="profile-split">
                <div>
                    <div class="profile-identity">
                        <span class="avatar">{{ Str::upper(Str::substr(auth()->user()->name,0,1)) }}</span>
                        <div><h2>{{ auth()->user()->name }}</h2><p>{{ auth()->user()->email }}</p></div>
                    </div>
                    <div class="profile-shortcuts">
                        @can('studio')
                            <a href="{{ route('studio') }}"><x-icon name="aperture" /> Photographer studio <x-icon name="arrow" /></a>
                        @else
                            <a href="{{ route('saved') }}"><x-icon name="saved" /> Saved shoots <x-icon name="arrow" /></a>
                            <a href="{{ route('bookings') }}"><x-icon name="bookings" /> My bookings <x-icon name="arrow" /></a>
                        @endcan
                        <a href="{{ route('places.index') }}"><x-icon name="pin" /> Photography locations <x-icon name="arrow" /></a>
                        <a href="{{ route('signout') }}">Sign out <x-icon name="arrow" /></a>
                    </div>
                </div>
                <div class="stack">
                    <form class="stack panel" method="post" action="{{ route('profile') }}">
                        @csrf @method('patch')
                        <h2>Profile details</h2>
                        <x-field name="name" label="Full name" :value="auth()->user()->name" autocomplete="name" required />
                        <x-field name="phone" label="Mobile number" type="tel" :value="auth()->user()->phone" autocomplete="tel" />
                        <button>Update profile</button>
                    </form>
                    <div class="panel stack">
                        <h2>Google sign-in</h2>
                        @if(!auth()->user()->google_id)
                            <form method="post" action="{{ route('google') }}">@csrf<button class="pill">Connect Google with this email</button></form>
                        @else
                            <p>Google is connected to your FrameWalk account.</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-layout>
