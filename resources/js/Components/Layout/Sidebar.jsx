// resources/js/Components/Layout/Sidebar.jsx - Light dashboard sidebar navigation.

import { Link, usePage } from '@inertiajs/react';
import { X } from 'lucide-react';
import useI18n from '@/Hooks/useI18n';
import { bottomItems, navItems } from './navigationItems';

function NavItem({ item, active, t }) {
    const Icon = item.icon;

    return (
        <Link
            href={item.href}
            className={`relative flex min-w-0 items-center gap-3 rounded-xl border-l-4 px-3 py-2.5 text-fluid-sm font-bold transition-all duration-150 ${
                active
                    ? 'border-[#2D8FFF] bg-[#EAF4FF] text-[#2D8FFF]'
                    : 'border-transparent text-[#6B7280] hover:bg-[#EAF4FF]/70 hover:text-[#10131A]'
            }`}
        >
            <Icon size={18} strokeWidth={active ? 2.3 : 1.8} />
            <span className="truncate">{t(item.labelKey)}</span>
        </Link>
    );
}

export default function Sidebar({ isOpen, onClose }) {
    const { url, props } = usePage();
    const { t } = useI18n();
    const { auth } = props;
    const permissions = auth?.user?.permissions ?? [];
    const canAccess = (item) => !item.permission || permissions.includes(item.permission);
    const visibleNavItems = navItems.filter(canAccess);
    const visibleBottomItems = bottomItems.filter(canAccess);
    const initial = auth?.user?.name?.[0]?.toUpperCase() ?? 'U';

    return (
        <aside
            className={`fixed inset-y-0 left-0 z-30 flex w-[220px] max-w-[82vw] flex-col border-r border-[#E5EDF7] bg-white shadow-sidebar transition-transform duration-300 lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0 ${
                isOpen ? 'translate-x-0' : '-translate-x-full'
            }`}
        >
            <div className="flex items-center justify-between px-4 py-5">
                <Link href="/dashboard" className="flex items-center gap-2">
                    <span className="flex h-10 w-10 items-center justify-center">
                        <img src="/images/logo.png" alt="Dirassa AI" className="h-10 w-10 object-contain" />
                    </span>
                    <span className="text-base font-black tracking-tight text-[#10131A]">
                        Dirassa <span className="text-[#2D8FFF]">AI</span>
                    </span>
                </Link>
                <button
                    type="button"
                    onClick={onClose}
                    aria-label="Fermer le menu"
                    title="Fermer le menu"
                    className="rounded-lg p-1 text-[#6B7280] hover:bg-[#F1F0FF] hover:text-[#1E1B4B] lg:hidden"
                >
                    <X size={18} />
                </button>
            </div>

            <div className="mx-4 mb-5 rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-3">
                <div className="flex items-center gap-3">
                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-sm font-bold text-white">
                        {initial}
                    </div>
                    <div className="min-w-0">
                        <p className="truncate text-sm font-bold text-[#10131A]">{auth?.user?.name ?? 'Étudiant'}</p>
                        <p className="mt-0.5 inline-flex rounded-full bg-[#EAF4FF] px-2 py-0.5 text-[10px] font-bold text-[#2D8FFF]">
                            BAC SVT
                        </p>
                    </div>
                </div>
            </div>

            <nav className="no-scrollbar flex-1 space-y-1 overflow-y-auto px-3">
                {visibleNavItems.map((item) => (
                    <NavItem
                        key={item.href}
                        item={item}
                        t={t}
                        active={url.startsWith(item.href)}
                    />
                ))}
            </nav>

            <div className="space-y-1 border-t border-[#E5EDF7] px-3 py-3">
                {visibleBottomItems.map((item) => (
                    <NavItem
                        key={item.href}
                        item={item}
                        t={t}
                        active={url.startsWith(item.href)}
                    />
                ))}
            </div>

            <div className="px-4 pb-4 pt-2 text-[11px] font-semibold text-[#9CA3AF]">
                Dirassa AI © {new Date().getFullYear()}
            </div>
        </aside>
    );
}
