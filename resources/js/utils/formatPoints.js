// resources/js/utils/formatPoints.js - Shared points and study-time formatting helpers.

export function formatPoints(points) {
    const value = Number(points) || 0;

    return new Intl.NumberFormat('fr-FR').format(value);
}

export function formatPointsLabel(points) {
    const value = Number(points) || 0;
    const label = value > 1 ? 'points' : 'point';

    return `${formatPoints(value)} ${label}`;
}

export function formatStudyMinutes(minutes) {
    const value = Number(minutes) || 0;
    const hours = Math.floor(value / 60);
    const remainingMinutes = value % 60;

    if (hours <= 0) {
        return `${remainingMinutes}min`;
    }

    if (remainingMinutes <= 0) {
        return `${hours}h`;
    }

    return `${hours}h ${remainingMinutes}min`;
}
