// resources/js/Components/Dashboard/NotificationsPanel.jsx - Recent notifications preview.

import { Bell } from 'lucide-react';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import SkeletonCard from '@/Components/common/SkeletonCard';

export default function NotificationsPanel({ notifications = [], loading = false, error = null }) {
    if (loading) return <SkeletonCard lines={4} />;

    return (
        <Card>
            <div className="mb-5 flex items-center justify-between">
                <h2 className="text-lg font-bold text-[#1E1B4B]">Notifications récentes</h2>
                <a href="/notifications" className="text-sm font-bold text-[#5B6CF9]">Tout voir</a>
            </div>

            {error && <EmptyState icon={Bell} title="Notifications indisponibles" description={error} />}

            {!error && notifications.length === 0 && (
                <EmptyState icon={Bell} title="Aucune notification" description="Tu es à jour pour le moment." />
            )}

            {!error && notifications.length > 0 && (
                <div className="space-y-3">
                    {notifications.slice(0, 3).map((notification) => (
                        <div key={notification.id} className="flex gap-3 rounded-2xl bg-[#F8F7FF] p-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-lg">
                                {notification.icon}
                            </div>
                            <div className="min-w-0">
                                <p className="font-bold text-[#1E1B4B]">{notification.title}</p>
                                <p className="truncate text-sm text-[#6B7280]">{notification.message}</p>
                                <p className="mt-1 text-xs font-semibold text-[#8B5CF6]">{notification.time}</p>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </Card>
    );
}
