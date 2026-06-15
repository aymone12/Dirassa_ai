// resources/js/Components/Layout/MobileBottomNav.jsx - Mobile app bottom navigation.

import { Link, usePage } from '@inertiajs/react';
import useI18n from '@/Hooks/useI18n';
import { navItems } from './navigationItems';

export default function MobileBottomNav() {
    const { url, props } = usePage();
    const { t } = useI18n();
    const permissions = props.auth?.user?.permissions ?? [];
    const canAccess = (item) => !item.permission || permissions.includes(item.permission);
    const visible = navItems.filter(canAccess).slice(0, 5);

    if (visible.length === 0) return null;

    return (
        <nav className="fixed inset-x-0 bottom-0 z-30 border-t border-[#E5E3FF] bg-white/95 px-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-2 shadow-dashboard-md backdrop-blur lg:hidden">
            <div className="mx-auto grid max-w-lg grid-cols-5 gap-1">
                {visible.map((item) => {
                    const Icon = item.icon;
                    const active = url.startsWith(item.href);

                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={`flex min-h-12 flex-col items-center justify-center gap-1 rounded-2xl px-1 text-[0.65rem] font-black transition ${
                                active ? 'bg-indigo-50 text-[#5B6CF9]' : 'text-[#6B7280] hover:bg-[#F8F7FF]'
                            }`}
                        >
                            <Icon size={18} />
                            <span className="max-w-full truncate">{t(item.labelKey)}</span>
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
