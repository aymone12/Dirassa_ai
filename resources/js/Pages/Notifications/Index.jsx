import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { Bell, BookOpen, Brain, CheckCircle, Sparkles, Target, Trash2 } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Components/Layout/AppLayout';
import useI18n from '@/Hooks/useI18n';

const iconMap = {
    bell: Bell,
    book: BookOpen,
    brain: Brain,
    check: CheckCircle,
    sparkles: Sparkles,
    target: Target,
};

export default function NotificationsIndex() {
    const { notifications: initialNotifications = [] } = usePage().props;
    const { t } = useI18n();
    const [notifications, setNotifications] = useState(initialNotifications);
    const [busy, setBusy] = useState(null);
    const unread = notifications.filter((n) => !n.read);

    const markRead = async (notification) => {
        if (notification.read) {
            if (notification.action_url) router.visit(notification.action_url);
            return;
        }

        setBusy(notification.id);

        try {
            const response = await axios.patch(`/api/notifications/${notification.id}/read`);
            const updated = response.data.data;
            setNotifications((items) => items.map((item) => (item.id === notification.id ? updated : item)));
            if (updated.action_url) router.visit(updated.action_url);
        } finally {
            setBusy(null);
        }
    };

    const markAllRead = async () => {
        setBusy('read-all');

        try {
            const response = await axios.patch('/api/notifications/read-all');
            setNotifications(response.data.data ?? []);
        } finally {
            setBusy(null);
        }
    };

    const deleteNotification = async (event, notification) => {
        event.stopPropagation();
        setBusy(notification.id);

        try {
            const response = await axios.delete(`/api/notifications/${notification.id}`);
            setNotifications(response.data.data ?? []);
        } finally {
            setBusy(null);
        }
    };

    const deleteAll = async () => {
        setBusy('delete-all');

        try {
            await axios.delete('/api/notifications');
            setNotifications([]);
        } finally {
            setBusy(null);
        }
    };

    return (
        <AppLayout title={t('notifications')}>
            <Head title={`${t('notifications')} — Dirassa AI`} />

            <div className="mx-auto max-w-4xl space-y-6">
                <section className="overflow-hidden rounded-[2rem] border border-[#E5EDF7] bg-white p-6 shadow-dashboard-md">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div className="flex items-center gap-4">
                            <div className="grid h-14 w-14 place-items-center rounded-2xl bg-[#EAF4FF] text-[#2D8FFF]">
                                <Bell size={24} />
                            </div>
                            <div>
                                <p className="text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">{t('notificationsCenter')}</p>
                                <h1 className="mt-1 text-3xl font-black text-[#10131A]">{t('notifications')}</h1>
                            </div>
                        </div>
                        <div className="flex flex-wrap gap-2">
                        {unread.length > 0 && (
                            <button
                                type="button"
                                onClick={markAllRead}
                                disabled={busy === 'read-all'}
                                className="rounded-2xl border border-[#B8DCFF] bg-[#EAF4FF] px-4 py-3 text-sm font-black text-[#2D8FFF] transition hover:bg-white disabled:opacity-60"
                            >
                                {t('markAllRead')}
                            </button>
                        )}
                        {notifications.length > 0 && (
                            <button
                                type="button"
                                onClick={deleteAll}
                                disabled={busy === 'delete-all'}
                                className="rounded-2xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-black text-red-500 transition hover:bg-white disabled:opacity-60"
                            >
                                {t('deleteAll')}
                            </button>
                        )}
                        </div>
                    </div>
                    <p className="mt-4 text-sm font-semibold text-[#6B7280]">
                        {unread.length > 0 ? `${unread.length} ${t('unreadNotificationsMessage')}` : t('upToDate')}
                    </p>
                </section>

                <div className="grid gap-4">
                    {notifications.map((notif) => {
                        const Icon = iconMap[notif.icon] ?? Bell;
                        return (
                            <article
                                key={notif.id}
                                role="button"
                                tabIndex={0}
                                onClick={() => markRead(notif)}
                                onKeyDown={(event) => {
                                    if (event.key === 'Enter') {
                                        markRead(notif);
                                    }
                                }}
                                className={`flex w-full cursor-pointer gap-4 rounded-[1.5rem] border bg-white p-4 text-left shadow-dashboard-sm transition hover:-translate-y-0.5 hover:border-[#2D8FFF] ${
                                    !notif.read ? 'border-[#B8DCFF]' : 'border-[#E5EDF7] opacity-80'
                                }`}
                            >
                                <div
                                    className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl"
                                    style={{ backgroundColor: `${notif.color}18` }}
                                >
                                    <Icon size={18} style={{ color: notif.color }} strokeWidth={2} />
                                </div>
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <p className="text-sm font-black text-[#10131A]">{notif.title}</p>
                                        <span className="shrink-0 rounded-full bg-[#F7FAFF] px-3 py-1 text-xs font-bold text-[#6B7280]">{notif.time}</span>
                                    </div>
                                    <p className="mt-1 text-sm font-semibold leading-6 text-[#6B7280]">{notif.body}</p>
                                </div>
                                {!notif.read && (
                                    <div className="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-[#2D8FFF]" />
                                )}
                                <button
                                    type="button"
                                    onClick={(event) => deleteNotification(event, notif)}
                                    className="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-red-400 transition hover:bg-red-50 hover:text-red-500"
                                    aria-label="Supprimer la notification"
                                >
                                    <Trash2 size={16} />
                                </button>
                            </article>
                        );
                    })}
                    {notifications.length === 0 && (
                        <div className="rounded-[1.5rem] border border-[#E5EDF7] bg-white p-8 text-center shadow-dashboard-sm">
                            <Bell className="mx-auto text-[#2D8FFF]" size={28} />
                            <p className="mt-3 text-lg font-black text-[#10131A]">{t('noNotifications')}</p>
                            <p className="mt-1 text-sm font-semibold text-[#6B7280]">{t('upToDate')}</p>
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
