<x-layout title="Weather"><div class="wrap narrow page stack">
<a href="{{ route('places.show',$location) }}">← {{ $location->name }}</a>
@if($report)
<p>Current {{ $report['current']['temperature_2m'] }} °C · {{ $report['current']['time'] }} NPT {{ $report['cached']?'(cached)':'' }}</p>
@if($day=$report['forecast'])<h1>Forecast for {{ $report['date'] }}</h1>
<p>Sunrise {{ $day['sunrise'] }} · Sunset {{ $day['sunset'] }} · {{ $day['temperature_2m_min'] }}–{{ $day['temperature_2m_max'] }} °C · Rain {{ $day['precipitation_probability_max'] }}%</p>
@else<p>Forecast available through {{ $report['through'] }}. Check closer to your shoot.</p>@endif
@else<p>Forecast unavailable. Try again later.</p>@endif
<a href="https://open-meteo.com/">Weather data by Open-Meteo</a></div></x-layout>
