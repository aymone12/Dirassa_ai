// resources/js/Components/common/SkeletonCard.jsx - Shared loading skeleton card.

export default function SkeletonCard({ lines = 3, className = '' }) {
    return (
        <div className={`rounded-2xl border border-[#E5E3FF] bg-white p-6 shadow-dashboard-sm ${className}`}>
            <div className="mb-5 h-10 w-10 animate-pulse rounded-xl bg-[#F1F0FF]" />
            <div className="space-y-3">
                {Array.from({ length: lines }).map((_, index) => (
                    <div
                        key={index}
                        className={`h-3 animate-pulse rounded-full bg-[#F1F0FF] ${index === lines - 1 ? 'w-2/3' : 'w-full'}`}
                    />
                ))}
            </div>
        </div>
    );
}
