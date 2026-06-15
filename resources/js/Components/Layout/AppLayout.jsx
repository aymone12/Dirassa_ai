// resources/js/Components/Layout/AppLayout.jsx - Authenticated light dashboard layout.

import { useState } from 'react';
import Sidebar from './Sidebar';
import Navbar from './Navbar';
import MobileBottomNav from './MobileBottomNav';
import ApiErrorListener from '@/Components/common/ApiErrorListener';

export default function AppLayout({ children, title = '' }) {
    const [sidebarOpen, setSidebarOpen] = useState(false);

    return (
        <div className="app-shell flex bg-gradient-to-br from-white via-[#F7FAFF] to-[#EEF6FF] font-inter text-[#10131A]">
            {sidebarOpen && (
                <button
                    type="button"
                    aria-label="Fermer le menu"
                    className="fixed inset-0 z-20 bg-[#1E1B4B]/40 backdrop-blur-sm lg:hidden"
                    onClick={() => setSidebarOpen(false)}
                />
            )}

            <Sidebar isOpen={sidebarOpen} onClose={() => setSidebarOpen(false)} />

            <div className="flex min-w-0 flex-1 flex-col">
                <Navbar title={title} onMenuClick={() => setSidebarOpen(true)} />

                <main className="min-w-0 flex-1 overflow-x-clip px-4 pb-28 pt-5 sm:px-6 sm:pt-6 lg:px-8 lg:pb-8">
                    <div className="app-container">
                        {children}
                    </div>
                </main>
            </div>

            <MobileBottomNav />
            <ApiErrorListener />
        </div>
    );
}
