<x-layout title="Sign out">
    <section class="wrap page narrow stack text-center">
        <img class="rounded-2xl w-full h-60 object-cover" src="{{ asset('images/tours.webp') }}" alt="">
        <h1>Sign out of FrameWalk?</h1>
        <form method="post" action="{{ route('logout') }}">@csrf<button>Sign out</button></form>
        <a href="{{ route('account') }}">Stay signed in</a>
    </section>
</x-layout>