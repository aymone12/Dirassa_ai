// resources/js/utils/formatDate.js - Shared date formatting helpers.

const DEFAULT_LOCALE = 'fr-FR';

export function formatDate(date, options = {}) {
    if (!date) return '—';

    return new Intl.DateTimeFormat(options.locale ?? DEFAULT_LOCALE, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        ...options,
    }).format(new Date(date));
}

export function formatShortDate(date, locale = DEFAULT_LOCALE) {
    return formatDate(date, {
        locale,
        day: '2-digit',
        month: 'short',
    });
}

export function formatWeekRange(startDate, locale = DEFAULT_LOCALE) {
    const start = new Date(startDate);
    const end = new Date(start);
    end.setDate(start.getDate() + 6);

    return `Semaine du ${formatShortDate(start, locale)} au ${formatShortDate(end, locale)}`;
}

export function formatRelativeDay(date, locale = DEFAULT_LOCALE) {
    const today = new Date();
    const target = new Date(date);
    const todayKey = today.toDateString();
    const targetKey = target.toDateString();

    if (todayKey === targetKey) {
        return "Aujourd'hui";
    }

    return new Intl.DateTimeFormat(locale, { weekday: 'long', day: '2-digit', month: 'short' }).format(target);
}
