// resources/js/Components/common/EmptyState.jsx - Shared empty-state block.

import Button from './Button';

export default function EmptyState({
    icon: Icon,
    title = 'Aucune donnée',
    description,
    actionLabel,
    onAction,
    className = '',
}) {
    return (
        <div className={`rounded-2xl border border-dashed border-[#E5E3FF] bg-white p-8 text-center ${className}`}>
            {Icon && (
                <div className="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-[#F1F0FF] text-[#5B6CF9]">
                    <Icon size={24} />
                </div>
            )}
            <h3 className="text-lg font-bold text-[#1E1B4B]">{title}</h3>
            {description && <p className="mx-auto mt-2 max-w-md text-sm text-[#6B7280]">{description}</p>}
            {actionLabel && onAction && (
                <Button className="mt-5" onClick={onAction}>
                    {actionLabel}
                </Button>
            )}
        </div>
    );
}
