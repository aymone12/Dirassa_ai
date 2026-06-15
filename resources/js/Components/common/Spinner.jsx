// resources/js/Components/common/Spinner.jsx - Shared gradient loading spinner.

export default function Spinner({ label = 'Chargement...', size = 'md', className = '' }) {
    const sizes = {
        sm: 'h-4 w-4 border-2',
        md: 'h-6 w-6 border-2',
        lg: 'h-10 w-10 border-4',
    };

    return (
        <div className={`inline-flex items-center gap-3 text-sm font-medium text-[#6B7280] ${className}`}>
            <span className={`${sizes[size]} animate-spin rounded-full border-[#E5E3FF] border-t-[#5B6CF9]`} />
            {label && <span>{label}</span>}
        </div>
    );
}
