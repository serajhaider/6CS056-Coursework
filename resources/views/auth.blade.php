<x-layout title="Account access" auth-page>
    @php
    $titles=['choices'=>'Sign in','signin'=>'Sign in with email','register'=>'Create an account','code'=>'Email sign-in','verify'=>'Check your email','forgot'=>'Forgot password?','reset'=>'Choose a password'];
    @endphp
    <div class="access-card {{ $mode }}">
        <div class="access-cover" style="--mountain:url('{{ asset('images/'.($mode==='register'?'heritage':'tours').'.webp') }}')"><x-brand /></div>
        <section class="access-form stack">
            <h1>{{ $titles[$mode] }}</h1>
            @if($mode==='choices')
            <form action="{{ route('google') }}" method="post">@csrf<button class="pill"><strong class="text-blue-700 text-xl">G</strong> Continue with Google</button></form>
            <a class="button" href="{{ route('email','signin') }}"><x-icon name="mail" /> Continue with email</a>
            @elseif($mode==='verify')
            <p>Enter the six-digit code within five minutes.</p>
            <form action="{{ route('verify') }}" method="post" class="stack">@csrf
                <x-field name="code" label="Email code" class="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required />
                <button>Verify and continue</button>
            </form>
            @if(session('challenge'))<form action="{{ route('resend') }}" method="post">@csrf<button class="link">Resend code</button></form>@endif
            <a href="{{ route('email','signin') }}">Change email address</a>
            @else
            @if(in_array($mode,['signin','register','code']))
            <div class="tabs"><a href="{{ route('email','signin') }}" @if($mode!=='register' ) aria-current="page" @endif>Sign in</a><a href="{{ route('email','register') }}" @if($mode==='register' ) aria-current="page" @endif>Register</a></div>
            @endif
            <form method="post" class="stack" action="{{ match($mode){'forgot'=>route('password.email'),'reset'=>route('password.update'),default=>route('authenticate',$mode)} }}">@csrf
                @if($mode==='reset')<input type="hidden" name="token" value="{{ $token }}">@endif
                @if($mode==='register')<x-field name="name" label="Full name" autocomplete="name" required />@endif
                <x-field name="email" label="Email address" type="email" :value="is_string(request('email'))?request('email'):''" autocomplete="email" required />
                @if(!in_array($mode,['code','forgot']))
                <x-field name="password" type="password" label="Password" :autocomplete="$mode==='signin'?'current-password':'new-password'" required />
                @if($mode!=='signin')<x-field name="password_confirmation" type="password" label="Confirm password (10+ characters)" autocomplete="new-password" required />@endif
                @endif
                <button>{{ match($mode){'signin'=>'Sign in','forgot'=>'Send reset link','reset'=>'Update password',default=>'Send verification code'} }}</button>
            </form>
            @if($mode==='signin')<a href="{{ route('email','code') }}">Sign in with an email code</a><a href="{{ route('password.request') }}">Forgot password?</a>@endif
            <a href="{{ route('login') }}">Back to sign-in options</a>
            @endif
            <a href="{{ route('explore') }}">Browse shoots</a>
        </section>
    </div>
</x-layout>