// resources/js/Components/Dashboard/CurrentCourses.jsx - Resume active courses block.

import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { BookOpen } from 'lucide-react';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import SkeletonCard from '@/Components/common/SkeletonCard';
import SubjectBadge from '@/Components/common/SubjectBadge';
import { COURSE_FALLBACK_THUMBNAIL, safeThumbnailUrl } from '@/utils/courseThumbnail';

export default function CurrentCourses({ courses = [], loading = false, error = null }) {
    if (loading) return <SkeletonCard lines={5} className="h-full" />;

    return (
        <Card className="h-full">
            <div className="mb-5">
                <h2 className="text-lg font-bold text-[#1E1B4B]">Cours en cours</h2>
                <p className="text-sm text-[#6B7280]">Reprendre là où tu t'es arrêté</p>
            </div>

            {error && <EmptyState icon={BookOpen} title="Cours indisponibles" description={error} />}

            {!error && courses.length === 0 && (
                <EmptyState icon={BookOpen} title="Aucun cours en cours" description="Commence un cours pour le retrouver ici." />
            )}

            {!error && courses.length > 0 && (
                <div className="space-y-4">
                    {courses.slice(0, 2).map((course) => {
                        const thumbnailUrl = safeThumbnailUrl(course.thumbnail);

                        return (
                            <article key={course.id} className="flex min-w-0 flex-col gap-4 rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-3 sm:flex-row">
                                <div className="flex aspect-video w-full shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-[#EAF4FF] to-white sm:w-28">
                                    <img
                                        src={thumbnailUrl}
                                        alt=""
                                        onError={(event) => {
                                            event.currentTarget.src = COURSE_FALLBACK_THUMBNAIL;
                                        }}
                                        className="h-full w-full object-cover"
                                    />
                                </div>
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <SubjectBadge subject={course.subject} />
                                        <span className="text-xs font-semibold text-[#6B7280]">{course.chapter}</span>
                                    </div>
                                    <h3 className="mt-2 truncate text-sm font-bold text-[#1E1B4B]">{course.title}</h3>
                                    <div className="mt-3 h-2 overflow-hidden rounded-full bg-white">
                                        <motion.div
                                            className="h-full rounded-full bg-gradient-to-r from-[#2D8FFF] to-[#7C6AF7]"
                                            initial={{ width: 0 }}
                                            animate={{ width: `${course.progress}%` }}
                                            transition={{ duration: 0.7, ease: 'easeOut' }}
                                        />
                                    </div>
                                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                                        <span className="text-xs font-semibold text-[#6B7280]">{course.progress}% terminé</span>
                                        <Link href={course.href} className="text-sm font-bold text-[#2D8FFF]">
                                            Continuer →
                                        </Link>
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}
        </Card>
    );
}
