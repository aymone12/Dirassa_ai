// resources/js/Components/common/Button.jsx - Shared dashboard button component.

import { motion } from 'framer-motion';
import { Loader2 } from 'lucide-react';

const variants = {
    primary: 'bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white shadow-dashboard-sm hover:shadow-dashboard-md',
    ghost: 'border border-[#E5E3FF] bg-white text-[#1E1B4B] hover:bg-[#F1F0FF]',
    danger: 'bg-[#EF4444] text-white hover:bg-red-600',
};

const sizes = {
    sm: 'h-9 rounded-xl px-3 text-xs',
    md: 'h-11 rounded-xl px-5 text-sm',
    lg: 'h-13 rounded-2xl px-7 py-4 text-base',
};

export default function Button({
    children,
    variant = 'primary',
    size = 'md',
    loading = false,
    disabled = false,
    type = 'button',
    className = '',
    ...props
}) {
    return (
        <motion.button
            type={type}
            whileTap={{ scale: disabled || loading ? 1 : 0.97 }}
            disabled={disabled || loading}
            className={`inline-flex items-center justify-center gap-2 font-semibold transition-all disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant]} ${sizes[size]} ${className}`}
            {...props}
        >
            {loading && <Loader2 size={16} className="animate-spin" />}
            {children}
        </motion.button>
    );
}
