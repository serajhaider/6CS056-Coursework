// The database and forms label latitude first. MapLibre expects longitude first.
export function mapPoint(latitude, longitude) {
    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return null;
    if (Math.abs(latitude) > 90 || Math.abs(longitude) > 180) return null;
    return [longitude, latitude];
}

export function distanceKm(from, latitude, longitude) {
    const rad = (n) => (n * Math.PI) / 180;
    const a =
        Math.sin(rad(latitude - from.latitude) / 2) ** 2 +
        Math.cos(rad(from.latitude)) *
            Math.cos(rad(latitude)) *
            Math.sin(rad(longitude - from.longitude) / 2) ** 2;
    return 12742 * Math.asin(Math.min(1, Math.sqrt(a)));
}
