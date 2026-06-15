// resources/js/Components/Layout/Navbar.jsx - Light dashboard top navigation.

import { Link, router, usePage } from '@inertiajs/react';
import { Bell, ChevronDown, LogOut, Menu, Search, Settings, User } from 'lucide-react';
import { useMemo, useState } from 'react';
import LanguageSwitcher from '@/Components/LanguageSwitcher';
import useI18n from '@/Hooks/useI18n';
import { formatDate } from '@/utils/formatDate';

function firstName(name) {
    return name?.split(' ')?.[0] ?? 'étudiant';
}

export default function Navbar({ title, onMenuClick }) {
    const { auth, unread_notifications_count: unreadNotificationsCount = 0 } = usePage().props;
    const { t } = useI18n();
    const [dropdownOpen, setDropdownOpen] = useState(false);
    const today = useMemo(() => formatDate(new Date(), { weekday: 'long', day: '2-digit', month: 'long' }), []);
    const initial = auth?.user?.name?.[0]?.toUpperCase() ?? 'U';

    const handleLogout = () => {
        router.post('/logout');
    };

    return (
        <header className="sticky top-0 z-20 flex min-h-16 shrink-0 items-center justify-between gap-3 border-b border-[#E5EDF7] bg-white/95 px-4 backdrop-blur sm:min-h-20 lg:px-8">
            <div className="flex min-w-0 flex-1 items-center gap-3 sm:gap-4">
                <button
                    type="button"
                    onClick={onMenuClick}
                    aria-label="Ouvrir le menu"
                    title="Ouvrir le menu"
                    className="rounded-xl p-2 text-[#6B7280] transition hover:bg-[#EAF4FF] hover:text-[#10131A] lg:hidden"
                >
                    <Menu size={22} />
                </button>
                <div className="min-w-0">
                    <p className="truncate text-fluid-lg font-extrabold text-[#10131A]">
                        Bonjour, {firstName(auth?.user?.name)} 👋
                    </p>
                    <p className="mt-0.5 truncate text-fluid-sm capitalize text-[#6B7280]">{title || today}</p>
                </div>
            </div>

            <div className="mx-2 hidden min-w-52 max-w-md flex-[0.8] xl:block">
                <label className="relative block">
                    <Search size={18} className="absolute left-4 top-1/2 -translate-y-1/2 text-[#6B7280]" />
                    <input
                        id="global-dashboard-search"
                        name="global_dashboard_search"
                        type="search"
                        placeholder="Chercher un cours, exercice..."
                        className="h-11 w-full rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] px-4 pl-11 text-sm text-[#10131A] outline-none transition placeholder:text-[#9CA3AF] focus:border-[#2D8FFF] focus:ring-4 focus:ring-[#2D8FFF]/10"
                    />
                </label>
            </div>

            <div className="flex shrink-0 items-center gap-1 sm:gap-2">
                <LanguageSwitcher compact />

                <Link
                    href="/notifications"
                    aria-label="Voir les notifications"
                    title="Voir les notifications"
                    className="relative rounded-xl border border-[#E5EDF7] bg-white p-2.5 text-[#6B7280] transition hover:bg-[#EAF4FF] hover:text-[#2D8FFF]"
                >
                    <Bell size={19} />
                    {unreadNotificationsCount > 0 && (
                        <span className="absolute right-2 top-2 h-2 w-2 rounded-full bg-[#EF4444]" />
                    )}
                </Link>

                <div className="relative">
                    <button
                        type="button"
                        onClick={() => setDropdownOpen(!dropdownOpen)}
                        aria-label="Ouvrir le menu du compte"
                        title="Ouvrir le menu du compte"
                        className="flex items-center gap-2 rounded-2xl border border-[#E5EDF7] bg-white px-2 py-1.5 transition hover:bg-[#EAF4FF]"
                    >
                        <span className="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#2D8FFF] to-[#7C6AF7] text-sm font-bold text-white">
                            {initial}
                        </span>
                        <ChevronDown size={15} className="hidden text-[#6B7280] sm:block" />
                    </button>

                    {dropdownOpen && (
                        <>
                            <button
                                type="button"
                                className="fixed inset-0 z-10 cursor-default"
                                onClick={() => setDropdownOpen(false)}
                                aria-label="Fermer le menu utilisateur"
                            />
                            <div className="absolute right-0 top-14 z-20 w-64 overflow-hidden rounded-2xl border border-[#E5EDF7] bg-white p-2 shadow-lg">
                                <div className="border-b border-[#E5EDF7] px-4 pb-3 pt-1">
                                    <p className="truncate text-sm font-bold text-[#10131A]">{auth?.user?.name}</p>
                                    <p className="truncate text-xs text-[#6B7280]">{auth?.user?.email}</p>
                                </div>
                                <div className="py-2">
                                    <Link
                                        href="/notifications"
                                        className="flex cursor-pointer items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-semibold text-[#6B7280] transition hover:bg-[#EAF4FF] hover:text-[#2D8FFF]"
                                        onClick={() => setDropdownOpen(false)}
                                    >
                                        <span className="relative">
                                            <Bell size={16} />
                                            {unreadNotificationsCount > 0 && (
                                                <span className="absolute -right-0.5 -top-0.5 h-2 w-2 rounded-full bg-[#EF4444]" />
                                            )}
                                        </span>
                                        {t('notifications')}
                                    </Link>
                                    <Link
                                        href="/settings"
                                        className="flex cursor-pointer items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-semibold text-[#6B7280] transition hover:bg-[#EAF4FF] hover:text-[#2D8FFF]"
                                        onClick={() => setDropdownOpen(false)}
                                    >
                                        <Settings size={16} />
                                        {t('settings')}
                                    </Link>
                                    <Link
                                        href="/profile"
                                        className="flex cursor-pointer items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-semibold text-[#6B7280] transition hover:bg-[#EAF4FF] hover:text-[#2D8FFF]"
                                        onClick={() => setDropdownOpen(false)}
                                    >
                                        <User size={16} />
                                        {t('profile')}
                                    </Link>
                                </div>
                                <div className="border-t border-[#E5EDF7] pt-2">
                                    <button
                                        type="button"
                                        onClick={handleLogout}
                                        className="flex w-full cursor-pointer items-center gap-3 rounded-lg px-4 py-2.5 text-left text-sm font-semibold text-red-500 transition hover:bg-red-50"
                                    >
                                        <LogOut size={16} />
                                        {t('logout')}
                                    </button>
                                </div>
                            </div>
                        </>
                    )}
                </div>
            </div>
        </header>
    );
}
