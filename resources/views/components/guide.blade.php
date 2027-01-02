@props(['byName'])
@php
    $notes = [
        ['lake', 'Phewa Lake', 'Pokhara', 'Frame the coloured bows of the boats from the shore. Leave room in the lower half of the frame for reflections.'],
        ['bhaktapur', 'Taumadhi Square', 'Bhaktapur', 'Stand back from the steps and follow the rooflines of Nyatapola. A person in the foreground gives the temple scale.'],
        ['hills', 'Nagarkot', 'Bhaktapur', 'Try a longer focal length to stack the ridges. Keep a pine branch in the foreground to frame the distant hills.'],
        ['patan', 'Patan Durbar Square', 'Lalitpur', 'Look for light crossing the brick lanes. Use a carved doorway to frame the scene and ask before taking a portrait.'],
        ['monkey', 'Swayambhunath', 'Kathmandu', 'Follow the line of the prayer flags towards the stupa. Leave the walking path clear as you compose the shot.'],
        ['pashupati', 'Pashupatinath', 'Kathmandu', 'Look for rooflines from a permitted public viewpoint. Respect local signs and avoid photographing private ceremonies or funeral rites.'],
    ];
@endphp
<section id="guide">
    <div class="section-heading"><h2>Six ideas for a photo walk</h2></div>
    <p class="section-intro">Use these illustrated ideas to plan an outing. Check the shoots list for sessions offered by the studio.</p>
    <div class="note-grid">
        @foreach($notes as [$photo,$title,$city,$tip])
            <article>
                <img src="{{ asset('images/framewalk/'.$photo.'.webp') }}" alt="" loading="lazy">
                <span class="eyebrow">{{ $city }}</span>
                <h3>{{ $title }}</h3>
                <p>{{ $tip }}</p>
                <div class="note-links">
                    <a href="{{ route('explore',['q'=>$city]) }}">Search {{ $city }} shoots →</a>
                    @if($location = $byName->get(Str::lower($title)))
                        <a href="{{ route('places.show', $location) }}">Meeting point</a>
                    @else
                        <a href="https://www.openstreetmap.org/search?query={{ rawurlencode($title.', Nepal') }}" target="_blank" rel="noopener noreferrer">OpenStreetMap ↗</a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</section>
