// resources/js/Components/Layout/navigationItems.js - Shared app navigation config.

import {
    BookOpen,
    Brain,
    CalendarDays,
    ClipboardList,
    CreditCard,
    FileText,
    LayoutDashboard,
    Map,
    Trophy,
    Users,
} from 'lucide-react';

export const navItems = [
    { labelKey: 'dashboard', href: '/dashboard', icon: LayoutDashboard, permission: 'dashboard.view' },
    { labelKey: 'parentDashboard', href: '/parent/dashboard', icon: Users, permission: 'parent-dashboard.view' },
    { labelKey: 'bacPath', href: '/courses', icon: Map, permission: 'courses.view' },
    { labelKey: 'planner', href: '/planner', icon: CalendarDays, permission: 'dashboard.view' },
    { labelKey: 'exercises', href: '/exercises', icon: BookOpen, permission: 'exercises.view' },
    { labelKey: 'exams', href: '/exams', icon: FileText, permission: 'exams.view' },
    { labelKey: 'examManagement', href: '/admin/exams', icon: FileText, permission: 'exams.manage' },
    { labelKey: 'bacSimulator', href: '/simulateur', icon: ClipboardList, permission: 'exams.view' },
    { labelKey: 'aiCoach', href: '/homework', icon: Brain, permission: 'homework.use' },
    { labelKey: 'leaderboard', href: '/leaderboard', icon: Trophy, permission: 'leaderboard.view' },
];

export const bottomItems = [
    { labelKey: 'billing', href: '/abonnement', icon: CreditCard, permission: 'billing.manage' },
];
