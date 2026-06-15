// resources/js/Components/common/SubjectBadge.jsx - Shared subject pill badge.

import { getSubjectColor, normalizeSubject } from '@/utils/subjectColor';

export default function SubjectBadge({ subject, className = '' }) {
    const normalized = normalizeSubject(subject);
    const color = getSubjectColor(normalized);

    return (
        <span
            className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-bold ${color.classes} ${className}`}
        >
            <span className={`h-1.5 w-1.5 rounded-full ${color.dotClass}`} />
            {normalized}
        </span>
    );
}
