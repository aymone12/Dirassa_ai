import { Link } from '@inertiajs/react';
import { Clock, Play } from 'lucide-react';
import { useEffect, useState } from 'react';
import { SubjectBadge, LevelBadge, DifficultyBadge } from '../UI/Badge';
import { COURSE_FALLBACK_THUMBNAIL, safeThumbnailUrl } from '@/utils/courseThumbnail';
import useI18n from '@/Hooks/useI18n';

function GeneratedCourseThumbnail({ title, subject }) {
    return (
        <div className="flex h-full w-full flex-col justify-between bg-gradient-to-br from-[#2D8FFF] via-[#5B6CF9] to-[#1E1B4B] p-5 text-white">
            <span className="w-fit rounded-full bg-white/15 px-3 py-1 text-xs font-black backdrop-blur">
                {subject}
            </span>
            <div>
                <p className="text-[11px] font-black uppercase tracking-[0.2em] text-white/70">Dirassa AI</p>
                <h3 className="mt-2 line-clamp-3 text-xl font-black leading-tight">{title}</h3>
            </div>
        </div>
    );
}

export default function CourseCard({ course, videoLanguage = 'fr' }) {
    const { t } = useI18n();
    const [imageFailed, setImageFailed] = useState(false);
    const meta = course.subject;
    const thumbnailUrl = safeThumbnailUrl(course.thumbnail_url);
    const hasVerifiedVideo = Boolean(course.video_available);
    const hasRealThumbnail = hasVerifiedVideo && thumbnailUrl !== COURSE_FALLBACK_THUMBNAIL && !imageFailed;
    const courseTitle = videoLanguage === 'ar' && course.title_ar ? course.title_ar : course.title;
    const displayTitle = courseTitle;

    useEffect(() => {
        setImageFailed(false);
    }, [thumbnailUrl]);

    return (
        <Link
            href={`/courses/${course.id}`}
            className="group relative flex flex-col overflow-hidden rounded-3xl border border-[#E5E3FF] bg-white shadow-dashboard-sm transition-all duration-300 hover:-translate-y-1 hover:border-[#C7D2FE] hover:shadow-dashboard-md"
        >
            {/* Thumbnail */}
            <div className="relative aspect-video overflow-hidden bg-[#F8F7FF]">
                {hasRealThumbnail ? (
                    <img
                        src={thumbnailUrl}
                        alt={displayTitle}
                        onError={() => setImageFailed(true)}
                        className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                    />
                ) : (
                    <GeneratedCourseThumbnail title={courseTitle} subject={meta?.name ?? t('generatedThumbnailBadge')} />
                )}
                {/* Gradient overlay */}
                <div className="absolute inset-0 bg-gradient-to-t from-[#1E1B4B]/45 via-transparent to-transparent opacity-70" />

                {/* Play button on hover */}
                {hasVerifiedVideo && (
                    <div className="absolute inset-0 flex items-center justify-center opacity-0 transition-opacity group-hover:opacity-100">
                        <div className="flex h-12 w-12 items-center justify-center rounded-full bg-white shadow-lg shadow-[#5B6CF9]/20">
                            <Play size={20} className="ml-0.5 text-[#5B6CF9]" fill="currentColor" />
                        </div>
                    </div>
                )}

                {/* Badges over thumbnail */}
                <div className="absolute bottom-2 left-2 right-2 flex items-end justify-between">
                    {meta && <SubjectBadge name={meta.name} color={meta.color} />}
                    {course.duration_minutes && (
                        <span className="flex items-center gap-1 rounded-full bg-white/90 px-2 py-0.5 text-xs font-bold text-[#1E1B4B] backdrop-blur-sm">
                            <Clock size={10} />
                            {course.duration_minutes} min
                        </span>
                    )}
                </div>
            </div>

            {/* Content */}
            <div className="flex flex-1 flex-col p-4">
                <h3 className="line-clamp-2 text-sm font-black text-[#1E1B4B] group-hover:text-[#5B6CF9]">
                    {displayTitle}
                </h3>
                {hasVerifiedVideo && course.video_title && course.video_title !== courseTitle && (
                    <p className="mt-1 line-clamp-1 text-[11px] font-bold text-[#2D8FFF]">
                        YouTube: {course.video_title}
                    </p>
                )}
                {course.description && (
                    <p className="mt-1 line-clamp-2 text-xs font-semibold text-[#6B7280]">{course.description}</p>
                )}
                {!hasVerifiedVideo && (
                    <p className="mt-2 rounded-2xl bg-[#FFF7ED] px-3 py-2 text-xs font-bold text-[#C2410C]">
                        Arabic video pending verification: we only show videos that match this exact course.
                    </p>
                )}

                <div className="mt-3 flex items-center gap-2">
                    <DifficultyBadge difficulty={course.difficulty} />
                    <LevelBadge level={course.level} />
                </div>

                {course.exercises_count > 0 && (
                    <p className="mt-3 rounded-2xl bg-[#F8F7FF] px-3 py-2 text-xs font-bold text-[#6B7280]">
                        {course.exercises_count} {t('exercisesCount')}
                    </p>
                )}
            </div>
        </Link>
    );
}
