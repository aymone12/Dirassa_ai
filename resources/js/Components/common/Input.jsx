// resources/js/Components/common/Input.jsx - Shared labeled dashboard input component.

export default function Input({
    label,
    error,
    icon: Icon,
    className = '',
    inputClassName = '',
    ...props
}) {
    return (
        <label className={`block ${className}`}>
            {label && (
                <span className="mb-1.5 block text-sm font-semibold text-[#1E1B4B]">
                    {label}
                </span>
            )}
            <span className="relative block">
                {Icon && (
                    <Icon
                        size={18}
                        className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[#6B7280]"
                    />
                )}
                <input
                    className={`w-full rounded-xl border border-[#E5E3FF] bg-white px-4 py-3 text-sm text-[#1E1B4B] outline-none transition placeholder:text-[#9CA3AF] focus:border-[#5B6CF9] focus:ring-4 focus:ring-[#5B6CF9]/10 ${Icon ? 'pl-10' : ''} ${error ? 'border-[#EF4444] focus:border-[#EF4444] focus:ring-[#EF4444]/10' : ''} ${inputClassName}`}
                    {...props}
                />
            </span>
            {error && <span className="mt-1.5 block text-xs font-medium text-[#EF4444]">{error}</span>}
        </label>
    );
}
