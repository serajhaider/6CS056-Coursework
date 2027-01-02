<footer class="site-end">
    <div class="wrap">
        <div class="end-links">
            <div><x-brand /><p>Photography sessions and group walks across Nepal.</p></div>
            <div>
                <h3>Discover</h3>
                <a href="{{ route('explore') }}">All shoots</a>
                <a href="{{ route('places.index') }}">Locations</a>
                <a href="{{ route('explore') }}#walks">Group photo walks</a>
            </div>
            <div>
                <h3>Plan a session</h3>
                <a href="{{ route('home') }}#how">How it works</a>
                @can('studio')
                    <a href="{{ route('studio') }}">Studio dashboard</a>
                @else
                    <a href="{{ route('saved') }}">Saved items</a>
                    <a href="{{ route('bookings') }}">My bookings</a>
                @endcan
            </div>
        </div>
        <div class="end-line">
            <span>© {{ now('Asia/Kathmandu')->year }} FrameWalk · Nepal</span>
            <a href="#main">Back to top ↑</a>
        </div>
    </div>
</footer>
