@props(['place','editable'=>false])
<div class="map-block">
    @if($editable)
        <h2>Meeting point preview</h2>
        <p>Choose a suggestion or type coordinates. Drag the pin to fine-tune the meeting point.</p>
    @endif
    <div id="map" data-lat="{{ $place->latitude }}" data-lng="{{ $place->longitude }}"
         data-name="{{ $place->name }}" data-address="{{ $place->address }}"
         @if($editable) data-editable @endif
         aria-label="Meeting point map" aria-describedby="map-status"></div>
    <p id="map-status" role="status">{{ $editable ? 'Enter coordinates to preview the pin.' : 'Use the written meeting details if the map is unavailable.' }}</p>
    <small>
        <a href="https://openfreemap.org/">OpenFreeMap</a> · <a href="https://openmaptiles.org/">OpenMapTiles</a> ·
        © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a> ·
        Powered by <a href="https://www.geoapify.com/">Geoapify</a> · GeoNames · OpenAddresses
    </small>
</div>
