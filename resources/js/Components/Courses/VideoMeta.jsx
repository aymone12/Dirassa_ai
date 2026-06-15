import { Clock, Eye, PlayCircle } from 'lucide-react';

function formatViews(n) {
    if (!n) return null;
    if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1)} M vues`;
    if (n >= 1_000)     return `${Math.round(n / 1000)} K vues`;
    return `${n} vues`;
}

export default function VideoMeta({ metadata }) {
    if (!metadata) return null;

    return (
        <div className="flex flex-wrap items-center gap-3">
            {metadata.channel && (
                <span className="text-sm font-black text-[#10131A]">{metadata.channel}</span>
            )}
            {metadata.duration_minutes && (
                <span className="flex items-center gap-1 rounded-full border border-[#B8DCFF] bg-[#EAF4FF] px-2.5 py-0.5 text-xs font-bold text-[#2D8FFF]">
                    <Clock size={10} />
                    {metadata.duration_minutes} min
                </span>
            )}
            {metadata.view_count > 0 && (
                <span className="flex items-center gap-1 text-xs font-semibold text-[#6B7280]">
                    <Eye size={12} />
                    {formatViews(metadata.view_count)}
                </span>
            )}
            <span className="ml-auto flex items-center gap-1 rounded-full border border-[#E5EDF7] bg-[#F7FAFF] px-2 py-0.5 text-xs font-bold text-[#6B7280]">
                <PlayCircle size={10} />
                {metadata.source === 'curated_catalog' ? 'Prof recommandé' : 'YouTube'}
                {metadata.language === 'ar' ? ' · AR' : metadata.language === 'fr' ? ' · FR' : ''}
            </span>
        </div>
    );
}
