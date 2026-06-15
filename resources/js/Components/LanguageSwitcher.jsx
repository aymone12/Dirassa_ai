import { router, usePage } from '@inertiajs/react';
import { ChevronDown, Languages } from 'lucide-react';
import { useEffect, useState } from 'react';
import useI18n from '@/Hooks/useI18n';

const fallbackLanguages = [
    { code: 'fr', label: 'Français', short: 'FR' },
    { code: 'ar', label: 'العربية', short: 'AR' },
    { code: 'en', label: 'English', short: 'EN' },
];

export default function LanguageSwitcher({ compact = false, variant = 'default', className = '' }) {
    const { locale } = usePage().props;
    const { t } = useI18n();
    const languages = locale?.available ?? fallbackLanguages;
    const [localCode, setLocalCode] = useState(() => {
        if (typeof window === 'undefined') return locale?.current ?? 'fr';

        return window.localStorage.getItem('dirassa_locale') ?? locale?.current ?? 'fr';
    });
    const currentCode = localCode;
    const current = languages.find((language) => language.code === currentCode) ?? languages[0];
    const [open, setOpen] = useState(false);

    useEffect(() => {
        document.documentElement.lang = currentCode;
        document.documentElement.dir = currentCode === 'ar' ? 'rtl' : 'ltr';
    }, [currentCode]);

    useEffect(() => {
        if (locale?.current && locale.current !== localCode) {
            setLocalCode(locale.current);
            window.localStorage.setItem('dirassa_locale', locale.current);
        }
    }, [locale?.current, localCode]);

    const changeLanguage = (language) => {
        setOpen(false);

        if (language.code === currentCode) {
            return;
        }

        setLocalCode(language.code);
        window.localStorage.setItem('dirassa_locale', language.code);
        window.dispatchEvent(new CustomEvent('dirassa:locale-change', { detail: { locale: language.code } }));

        router.post(
            '/language',
            { language: language.code },
            {
                preserveScroll: true,
                preserveState: true,
            },
        );
    };

    const isFooter = variant === 'footer';
    const buttonClass = isFooter
        ? 'inline-flex min-w-[150px] items-center justify-center gap-3 rounded-full border border-white/70 bg-transparent px-6 py-3 text-base font-bold text-white shadow-[0_0_24px_-14px_rgba(139,92,246,0.9)] backdrop-blur transition-all hover:border-[#8B5CF6] hover:bg-gradient-to-r hover:from-[#5B6CF9]/20 hover:to-[#8B5CF6]/20'
        : 'inline-flex items-center gap-2 rounded-xl border border-[#B8DCFF] bg-[#EAF4FF] px-3 py-2 text-xs font-black text-[#2D8FFF] shadow-sm transition-colors hover:border-[#2D8FFF] hover:bg-white';
    const menuClass = isFooter
        ? 'absolute bottom-14 left-0 z-30 w-52 overflow-hidden rounded-2xl border border-[#8B5CF6]/30 bg-[#10101A]/95 p-1 shadow-2xl backdrop-blur-xl'
        : 'absolute right-0 top-11 z-30 w-48 overflow-hidden rounded-2xl border border-[#E5EDF7] bg-white p-1 shadow-2xl';

    return (
        <div className={`relative ${className}`}>
            <button
                type="button"
                onClick={() => setOpen((value) => !value)}
                className={buttonClass}
                aria-label={t('changeLanguage')}
            >
                {!isFooter && <Languages size={15} className="text-[#2D8FFF]" />}
                <span>{compact ? current.short : current.label}</span>
                <ChevronDown size={isFooter ? 20 : 14} className={`transition-transform ${open ? 'rotate-180' : ''}`} />
            </button>

            {open && (
                <>
                    <button
                        type="button"
                        className="fixed inset-0 z-20 cursor-default"
                        aria-label={t('closeLanguageMenu')}
                        onClick={() => setOpen(false)}
                    />
                    <div className={menuClass}>
                        {languages.map((language) => (
                            <button
                                type="button"
                                key={language.code}
                                onClick={() => changeLanguage(language)}
                                className={`flex w-full items-center justify-between rounded-xl px-3 py-2 text-sm transition-colors ${
                                    language.code === currentCode
                                        ? 'bg-[#EAF4FF] text-[#2D8FFF]'
                                        : 'text-[#6B7280] hover:bg-[#F7FAFF] hover:text-[#10131A]'
                                }`}
                            >
                                <span>{language.label}</span>
                                <span className="text-xs font-bold">{language.short}</span>
                            </button>
                        ))}
                    </div>
                </>
            )}
        </div>
    );
}
