@props(['title'=>'Photography in Nepal','authPage'=>false])
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title }} · FrameWalk</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="{{ request()->routeIs('home')?'front':'' }} {{ $authPage?'access':'' }}">
@if(!$authPage)
<header class="bar"><div class="wrap row"><x-brand/>
<nav aria-label="Main">
@foreach(['home'=>'Home','explore'=>'Explore','saved'=>'Saved','bookings'=>'Bookings','account'=>'Account'] as $icon=>$label)
<a href="{{ $icon==='home'?route('home'):url($icon) }}" @if(request()->routeIs($icon)||($icon==='explore' && request()->routeIs('package','places.*'))) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}</a>
@endforeach
</nav>
<a class="pill mobile" href="{{ url('account') }}"><x-icon name="account"/> Account</a>
</div></header>
@endif
<main>
@if(session('status'))<p role="status" class="notice wrap">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert" class="notice error wrap">@foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>@endif
{{ $slot }}
</main>
</body></html>
