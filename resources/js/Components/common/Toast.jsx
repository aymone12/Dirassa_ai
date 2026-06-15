// resources/js/Components/common/Toast.jsx - Shared inline dashboard toast message.

import { AlertCircle, CheckCircle2, Info, XCircle } from 'lucide-react';

const variants = {
    success: {
        icon: CheckCircle2,
        className: 'border-[#A7F3D0] bg-[#D1FAE5] text-[#047857]',
    },
    error: {
        icon: XCircle,
        className: 'border-[#FECACA] bg-[#FEE2E2] text-[#B91C1C]',
    },
    warning: {
        icon: AlertCircle,
        className: 'border-[#FDE68A] bg-[#FEF3C7] text-[#B45309]',
    },
    info: {
        icon: Info,
        className: 'border-[#BFDBFE] bg-[#DBEAFE] text-[#1D4ED8]',
    },
};

export default function Toast({ type = 'info', title, message, className = '' }) {
    const variant = variants[type] ?? variants.info;
    const Icon = variant.icon;

    return (
        <div className={`flex items-start gap-3 rounded-2xl border p-4 ${variant.className} ${className}`}>
            <Icon size={20} className="mt-0.5 shrink-0" />
            <div>
                {title && <p className="font-bold">{title}</p>}
                {message && <p className="mt-0.5 text-sm opacity-85">{message}</p>}
            </div>
        </div>
    );
}
