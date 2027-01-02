@props(['title'=>'Photography in Nepal','authPage'=>false])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} · FrameWalk</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="{{ request()->routeIs('home')?'front':'' }} {{ $authPage?'access':'' }}">
@if(!$authPage)
    <a class="skip-content" href="#main">Skip to content</a>
    <header class="bar">
        <div class="wrap row">
            <x-brand />
            <nav aria-label="Main">
                @foreach(['home'=>'Home','explore'=>'Explore','places.index'=>'Locations','saved'=>'Saved','bookings'=>'Bookings','account'=>'Account'] as $page=>$label)
                    @if($page==='saved' && auth()->user()?->isStudio())
                        <a href="{{ route('studio') }}" @if(request()->routeIs('studio','records.*')) aria-current="page" @endif><x-icon name="aperture" />Studio</a>
                    @elseif($page!=='bookings' || !auth()->user()?->isStudio())
                        @php($active = match($page) {'places.index'=>'places.*','explore'=>'explore','bookings'=>'bookings*',default=>$page})
                        <a class="{{ $page==='account'?'account-link':'' }}" href="{{ route($page) }}"
                           @if(request()->routeIs($active) || ($page==='explore' && request()->routeIs('package','book*') && !request()->routeIs('bookings*'))) aria-current="page" @endif>
                            <x-icon :name="$page==='places.index'?'pin':$page" />{{ $page==='account' && !auth()->check() ? 'Sign in' : $label }}
                        </a>
                    @endif
                @endforeach
            </nav>
            <a class="pill mobile" href="{{ route('account') }}"><x-icon name="account" /> {{ auth()->check()?'Account':'Sign in' }}</a>
        </div>
    </header>
@endif
<main id="main">
    @if(session('status'))<p role="status" class="notice wrap">{{ session('status') }}</p>@endif
    @if($errors->any())<div role="alert" class="notice error wrap">@foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>@endif
    {{ $slot }}
</main>
@if(!$authPage && request()->routeIs('home','explore','package','places.*','saved','bookings','account'))
    <x-footer />
@endif
</body>
</html>
