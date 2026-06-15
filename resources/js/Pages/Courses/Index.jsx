import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Filter, Search } from 'lucide-react';
import axios from 'axios';
import AppLayout from '../../Components/Layout/AppLayout';
import CourseCard from '../../Components/Courses/CourseCard';
import useI18n from '@/Hooks/useI18n';

export default function CoursesIndex() {
    const { t } = useI18n();
    const videoLanguage = 'ar';

    const [courses, setCourses]   = useState([]);
    const [loading, setLoading]   = useState(true);
    const [search, setSearch]     = useState('');
    const [difficulty, setDiff]   = useState('');
    const [page, setPage]         = useState(1);
    const [meta, setMeta]         = useState(null);
    const [error, setError]       = useState(null);

    const fetchCourses = (params = {}) => {
        setLoading(true);
        setError(null);
        axios.get('/api/courses', { params: { search, difficulty, page, language: videoLanguage, ...params } })
            .then((r) => {
                setCourses(r.data.data ?? []);
                setMeta(r.data.meta ?? null);
            })
            .catch((err) => {
                setCourses([]);
                setError(err.friendly?.message ?? err.response?.data?.message ?? 'Impossible de charger les cours.');
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchCourses(); }, [page]);

    const handleSearch = (e) => {
        e.preventDefault();
        setPage(1);
        fetchCourses({ search, difficulty, page: 1 });
    };

    return (
        <AppLayout title={t('courses')}>
            <Head title={`${t('courses')} — Dirassa AI`} />

            <div className="mx-auto max-w-7xl space-y-6">
                <section className="rounded-[2rem] border border-[#E5EDF7] bg-white p-6 shadow-dashboard-sm">
                    <p className="text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">{t('courses')}</p>
                    <h2 className="mt-2 text-3xl font-black tracking-tight text-[#1E1B4B] md:text-4xl">
                        {t('coursesPageTitle')}
                    </h2>
                    <p className="mt-3 max-w-2xl text-sm font-semibold leading-6 text-[#6B7280]">
                        {t('coursesPageSubtitle')}
                    </p>
                </section>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E5EDF7] bg-white p-4 shadow-dashboard-sm">
                    <div>
                        <p className="text-xs font-black uppercase tracking-[0.16em] text-[#6B7280]">{t('videoLanguage')}</p>
                        <p className="mt-1 text-sm font-semibold text-[#6B7280]">
                            {t('videoLanguageHelp')}
                        </p>
                    </div>
                    <span className="rounded-2xl bg-[#ECFDF5] px-4 py-2 text-sm font-black text-[#047857]">
                        العربية فقط
                    </span>
                </div>

                {error && (
                    <div className="rounded-2xl border border-[#EF4444]/30 bg-[#FEF2F2] px-4 py-3 text-sm font-semibold text-[#B91C1C]">
                        {error}
                    </div>
                )}

                {/* Filters */}
                <form onSubmit={handleSearch} className="flex flex-wrap gap-3 rounded-3xl border border-[#E5EDF7] bg-white p-4 shadow-dashboard-sm">
                    <div className="relative flex-1 min-w-48">
                        <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[#9CA3AF]" />
                        <input
                            type="text"
                            placeholder={t('searchCourse')}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="w-full rounded-xl border border-[#E5EDF7] bg-[#F7FAFF] py-2 pl-9 pr-4 text-sm font-semibold text-[#10131A] placeholder-[#9CA3AF] focus:border-[#2D8FFF] focus:outline-none"
                        />
                    </div>
                    <select
                        value={difficulty}
                        onChange={(e) => setDiff(e.target.value)}
                        className="rounded-xl border border-[#E5EDF7] bg-[#F7FAFF] px-4 py-2 text-sm font-semibold text-[#10131A] focus:border-[#2D8FFF] focus:outline-none"
                    >
                        <option value="">{t('allDifficulties')}</option>
                        <option value="facile">{t('easy')}</option>
                        <option value="moyen">{t('medium')}</option>
                        <option value="difficile">{t('hard')}</option>
                    </select>
                    <button
                        type="submit"
                        className="flex items-center gap-2 rounded-xl bg-[#2D8FFF] px-4 py-2 text-sm font-black text-white transition hover:brightness-110"
                    >
                        <Filter size={14} />
                        {t('filter')}
                    </button>
                </form>

                {/* Grid */}
                {loading ? (
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {[...Array(6)].map((_, i) => (
                            <div key={i} className="aspect-video animate-pulse rounded-2xl bg-[#EEF2FF]" />
                        ))}
                    </div>
                ) : courses.length === 0 ? (
                    <div className="rounded-3xl border border-[#E5EDF7] bg-white py-16 text-center text-[#6B7280]">
                        {t('noCoursesFound')}
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {courses.map((course) => (
                            <CourseCard key={course.id} course={course} videoLanguage={videoLanguage} />
                        ))}
                    </div>
                )}

                {/* Pagination */}
                {meta && meta.last_page > 1 && (
                    <div className="flex justify-center gap-2">
                        {[...Array(meta.last_page)].map((_, i) => (
                            <button
                                key={i}
                                onClick={() => setPage(i + 1)}
                                className={`h-8 w-8 rounded-lg text-sm font-medium transition-colors ${
                                    page === i + 1
                                        ? 'bg-[#5B6CF9] text-white'
                                        : 'border border-[#E5EDF7] text-[#6B7280] hover:border-[#2D8FFF] hover:text-[#10131A]'
                                }`}
                            >
                                {i + 1}
                            </button>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
