import { Link } from '@inertiajs/react';
import { BookOpen, Clock, ArrowRight } from 'lucide-react';
import { COURSE_FALLBACK_THUMBNAIL, safeThumbnailUrl } from '@/utils/courseThumbnail';

export default function RemediationSuggestion({ courses = [], message }) {
    if (!courses || courses.length === 0) return null;

    return (
        <div className="mt-6 rounded-2xl border border-[#B8DCFF] bg-[#EAF4FF] p-5">
            <div className="mb-4 flex items-center gap-2">
                <BookOpen size={18} className="text-[#2D8FFF]" strokeWidth={1.5} />
                <p className="text-sm font-black text-[#2D8FFF]">
                    Pour mieux comprendre, regarde ces cours :
                </p>
            </div>

            {message && (
                <p className="mb-4 text-sm font-semibold text-[#6B7280]">{message}</p>
            )}

            <div className="space-y-3">
                {courses.map((course) => {
                    const thumbnailUrl = safeThumbnailUrl(course.thumbnail_url);

                    return (
                        <div
                            key={course.id}
                            className="flex items-center gap-3 rounded-xl border border-[#E5EDF7] bg-white p-3"
                        >
                            <img
                                src={thumbnailUrl}
                                alt={course.title}
                                onError={(event) => {
                                    event.currentTarget.src = COURSE_FALLBACK_THUMBNAIL;
                                }}
                                className="h-10 w-10 rounded-lg object-cover"
                            />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-black text-[#10131A]">{course.title}</p>
                                {course.duration_minutes && (
                                    <div className="mt-0.5 flex items-center gap-1 text-xs font-semibold text-[#6B7280]">
                                        <Clock size={10} />
                                        {course.duration_minutes} min
                                    </div>
                                )}
                            </div>
                            <Link
                                href={`/courses/${course.id}`}
                                className="flex items-center gap-1 whitespace-nowrap rounded-lg bg-[#2D8FFF] px-3 py-1.5 text-xs font-black text-white transition hover:brightness-110"
                            >
                                Voir le cours
                                <ArrowRight size={12} />
                            </Link>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
