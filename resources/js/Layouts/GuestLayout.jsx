import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';

export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col items-center bg-surface text-on-surface font-body-md pt-6 sm:justify-center sm:pt-0">
            <div>
                <Link href="/" className="font-logo font-bold text-3xl lowercase text-white flex flex-col items-center gap-4 tracking-tight">
                    <ApplicationLogo className="h-20 w-auto object-contain" />
                    dirassa ai
                </Link>
            </div>

            <div className="mt-8 w-full overflow-hidden bg-surface-container border border-white/10 px-6 py-8 shadow-2xl sm:max-w-md sm:rounded-2xl">
                {children}
            </div>
        </div>
    );
}
