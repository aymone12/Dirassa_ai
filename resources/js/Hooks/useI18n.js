import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import translations from '@/i18n/translations';

const fallbackLocale = 'fr';

function readPath(source, key) {
    return key.split('.').reduce((value, segment) => {
        if (value && Object.prototype.hasOwnProperty.call(value, segment)) {
            return value[segment];
        }

        return undefined;
    }, source);
}

function interpolate(value, params = {}) {
    if (typeof value !== 'string') {
        return value;
    }

    return value.replace(/\{(\w+)\}/g, (match, key) => (
        Object.prototype.hasOwnProperty.call(params, key) ? params[key] : match
    ));
}

export default function useI18n() {
    const { locale } = usePage().props;
    const [storedLocale, setStoredLocale] = useState(() => {
        if (typeof window === 'undefined') return null;

        return window.localStorage.getItem('dirassa_locale');
    });
    const current = storedLocale || locale?.current || fallbackLocale;
    const dictionary = translations[current] ?? translations[fallbackLocale];
    const fallbackDictionary = translations[fallbackLocale];

    useEffect(() => {
        const next = locale?.current;

        if (next && next !== storedLocale) {
            window.localStorage.setItem('dirassa_locale', next);
            setStoredLocale(next);
        }
    }, [locale?.current, storedLocale]);

    useEffect(() => {
        const handleLocaleChange = (event) => {
            const next = event.detail?.locale;

            if (next) {
                setStoredLocale(next);
            }
        };

        window.addEventListener('dirassa:locale-change', handleLocaleChange);

        return () => window.removeEventListener('dirassa:locale-change', handleLocaleChange);
    }, []);

    useEffect(() => {
        document.documentElement.lang = current;
        document.documentElement.dir = current === 'ar' ? 'rtl' : 'ltr';
    }, [current]);

    const t = useCallback((key, params) => interpolate(
        readPath(dictionary, key) ?? readPath(fallbackDictionary, key) ?? key,
        params,
    ), [dictionary, fallbackDictionary]);

    return {
        locale: current,
        dir: current === 'ar' ? 'rtl' : 'ltr',
        t,
    };
}
