import { Loader2 } from 'lucide-react';

const variants = {
    primary: 'bg-[#F5A623] text-[#0A0A0F] hover:bg-[#FFD166] active:scale-[0.97]',
    ghost:   'border border-white/10 text-white hover:border-[#F5A623] hover:text-[#F5A623]',
    teal:    'bg-[#00D4AA] text-[#0A0A0F] hover:bg-[#00e6b8] active:scale-[0.97]',
    danger:  'border border-[#EF4444]/30 bg-[#EF4444]/10 text-[#EF4444] hover:bg-[#EF4444]/20',
    amber:   'border border-[#F5A623]/30 bg-[#F5A623]/10 text-[#F5A623] hover:bg-[#F5A623]/20',
};

const sizes = {
    sm: 'h-8 px-3 text-xs rounded-lg',
    md: 'h-10 px-4 text-sm rounded-xl',
    lg: 'h-12 px-6 text-base rounded-xl',
};

export default function Button({
    children,
    variant = 'primary',
    size = 'md',
    loading = false,
    disabled = false,
    className = '',
    ...props
}) {
    return (
        <button
            disabled={disabled || loading}
            className={`
                inline-flex items-center justify-center gap-2 font-semibold transition-all duration-150
                disabled:cursor-not-allowed disabled:opacity-50
                ${variants[variant]} ${sizes[size]} ${className}
            `}
            {...props}
        >
            {loading && <Loader2 size={14} className="animate-spin" />}
            {children}
        </button>
    );
}
