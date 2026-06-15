import { useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import {
    IconBook2,
    IconBrain,
    IconCalendarStats,
    IconChartBar,
    IconDashboard,
    IconLogout,
    IconMenu2,
    IconPencilQuestion,
    IconUserCircle,
    IconX,
} from '@tabler/icons-react';

const navItems = [
    { label: 'Dashboard', href: '/dashboard', icon: IconDashboard },
    { label: 'Courses', href: '/courses', icon: IconBook2 },
    { label: 'Study Plan', href: '/study-plan', icon: IconCalendarStats },
    { label: 'AI Tutor', href: '/ai-tutor', icon: IconBrain },
    { label: 'Exercises', href: '/exercises', icon: IconPencilQuestion },
    { label: 'Leaderboard', href: '/leaderboard', icon: IconChartBar },
    { label: 'Profile', href: '/profile', icon: IconUserCircle },
];

export default function Navbar({
    active = 'Dashboard',
    user = { name: 'Student', avatar: null },
    onLogout,
}) {
    const [isOpen, setIsOpen] = useState(false);

    const sidebar = (
        <aside className="dashboard-sidebar">
            <a className="dashboard-sidebar__brand" href="/dashboard">
                <span>Ø¯</span>
                Dirasati
            </a>

            <nav className="dashboard-sidebar__nav" aria-label="Dashboard navigation">
                {navItems.map(({ label, href, icon: Icon }) => (
                    <a
                        className={active === label ? 'active' : ''}
                        href={href}
                        key={label}
                        onClick={() => setIsOpen(false)}
                    >
                        <Icon size={20} />
                        {label}
                    </a>
                ))}
            </nav>

            <div className="dashboard-sidebar__bottom">
                <button type="button" onClick={onLogout}>
                    <IconLogout size={19} />
                    Logout
                </button>
                <div className="dashboard-user">
                    {user.avatar ? <img src={user.avatar} alt="" /> : <span>{user.name?.slice(0, 1) ?? 'S'}</span>}
                    <strong>{user.name}</strong>
                </div>
            </div>
        </aside>
    );

    return (
        <>
            <button
                className="dashboard-menu-button"
                type="button"
                aria-label="Toggle dashboard navigation"
                aria-expanded={isOpen}
                onClick={() => setIsOpen((current) => !current)}
            >
                {isOpen ? <IconX size={22} /> : <IconMenu2 size={22} />}
            </button>

            <div className="dashboard-sidebar-shell">{sidebar}</div>

            <AnimatePresence>
                {isOpen && (
                    <motion.div
                        className="dashboard-sidebar-drawer"
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        onClick={() => setIsOpen(false)}
                    >
                        <motion.div
                            initial={{ x: -320 }}
                            animate={{ x: 0 }}
                            exit={{ x: -320 }}
                            transition={{ type: 'spring', stiffness: 260, damping: 28 }}
                            onClick={(event) => event.stopPropagation()}
                        >
                            {sidebar}
                        </motion.div>
                    </motion.div>
                )}
            </AnimatePresence>
        </>
    );
}


