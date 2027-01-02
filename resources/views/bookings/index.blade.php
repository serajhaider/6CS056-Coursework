<x-layout title="My bookings">
    <div class="wrap journal inner-journal">
        <section>
            <div class="eyebrow">Your schedule</div>
            <div class="section-heading"><h1>My bookings</h1><a href="#my-walks">Group walks ↓</a></div>
            @if($counts->sum())
                <div class="jump-row">
                    <a href="{{ route('bookings') }}" @if(!$filter) aria-current="page" @endif>All <span>{{ $counts->sum() }}</span></a>
                    @foreach(['pending','approved','completed','cancelled','declined'] as $state)
                        @if($counts->has($state))
                            <a href="{{ route('bookings',['status'=>$state]) }}" @if($filter===$state) aria-current="page" @endif>{{ ucfirst($state) }} <span>{{ $counts[$state] }}</span></a>
                        @endif
                    @endforeach
                </div>
            @endif
            <div class="reservations">
                @forelse($bookings as $booking)
                    <a class="ticket" href="{{ route('bookings.show',$booking) }}">
                        @if($booking->package?->active)
                            <img src="{{ $booking->package->coverUrl() }}" alt="" loading="lazy">
                        @else
                            <span class="retired-cover"><x-icon name="aperture" /></span>
                        @endif
                        <div>
                            <div class="ticket-meta">
                                <span class="badge" data-state="{{ $booking->status }}">{{ ucfirst($booking->status) }}</span>
                                <small>{{ $booking->reference }}</small>
                            </div>
                            <h2>{{ $booking->title }}</h2>
                            <p>{{ $booking->start->setTimezone('Asia/Kathmandu')->format('D, j M Y · g:i a') }} NPT</p>
                            <div class="ticket-meta"><strong>NPR {{ number_format($booking->price) }}</strong><span>View details →</span></div>
                        </div>
                    </a>
                @empty
                    @if($counts->sum())
                        <p class="notice">No bookings on this page. <a href="{{ route('bookings') }}">Show all bookings →</a></p>
                    @else
                        <div class="empty-panel">
                            <div>
                                <x-icon name="bookings" />
                                <h2>No bookings yet</h2>
                                <p>Choose a shoot and request a time. You’ll see the photographer’s reply and your meeting instructions here.</p>
                                <a class="button" href="{{ route('explore') }}">Explore shoots <x-icon name="arrow" /></a>
                            </div>
                            <img src="{{ asset('images/framewalk/patan.webp') }}" alt="Sunlit brick lane in Patan">
                        </div>
                    @endif
                @endforelse
            </div>
            {{ $bookings->links() }}
        </section>
        <section id="my-walks">
            <div class="section-heading"><h2>Group walks</h2><a href="{{ route('explore') }}#walks">Explore walks <x-icon name="arrow" /></a></div>
            @forelse($registrations as $registration)
                @include('walk',['walk'=>$registration->walk,'registered'=>true])
            @empty
                <div class="walk-note"><x-icon name="explore" /><div><h3>No walk registrations yet</h3><p>Join a group outing to practise photography with others. Your walk details will appear here.</p></div></div>
            @endforelse
        </section>
        @if($suggestions->isNotEmpty())
            <section class="grid-view">
                <div class="section-heading"><h2>Plan your next shoot</h2><a href="{{ route('explore') }}">All shoots <x-icon name="arrow" /></a></div>
                <div class="cards">@foreach($suggestions as $p)<x-card :p="$p" />@endforeach</div>
            </section>
        @endif
        <x-steps />
    </div>
</x-layout>
