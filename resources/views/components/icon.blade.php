@props(['name'])
@php
$paths=[
'aperture'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M14 2.3 20 13M21.4 8H9M19 19 13 8M10 21.7 4 11M2.6 16H15M5 5l6 11',
'home'=>'M3 10l9-8 9 8v10H3zM9 20v-7h6v7',
'explore'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M16 8l-2.5 5.5L8 16l2.5-5.5z',
'saved'=>'M12 21 3.6 12.3C-2 6 6-1 12 6c6-7 14 0 8.4 6.3Z',
'bookings'=>'M4 5h16v16H4zM4 10h16M8 3v4m8-4v4',
'account'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 8 0 0 1 16 0',
'pin'=>'M12 22s8-8 8-13a8 8 0 1 0-16 0c0 5 8 13 8 13zm3-13a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
'search'=>'M18 10a8 8 0 1 1-16 0 8 8 0 1 1 16 0m-2 6 6 6',
'arrow'=>'M5 19 19 5M6 5h13v13','back'=>'M20 12H4m7-7-7 7 7 7',
'clock'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2',
'filter'=>'M2 7h5m5 0h10M2 17h10m5 0h5M7 4h5v6H7zM12 14h5v6h-5z',
'mail'=>'M2 5h20v14H2zM2 5l10 8L22 5'
];
@endphp
<svg aria-hidden="true" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" fill="none"><path d="{{ $paths[$name] }}"/></svg>
