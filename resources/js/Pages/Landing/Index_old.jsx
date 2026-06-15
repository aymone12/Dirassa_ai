import { Head, Link } from '@inertiajs/react';
import { ArrowRight, ChevronDown, Globe2, Infinity, Menu, Play, Sparkles, Star, X } from 'lucide-react';
import { useState } from 'react';

const BG_VIDEO = '/videos/dirassa-astronaut-hero.mp4';

const languages = {
    fr: {
        dir: 'ltr',
        nav: [{ label: 'Fonctionnalités', dropdown: true }, { label: 'Méthode' }, { label: 'Matières' }, { label: 'Tarifs' }],
        login: 'Connexion',
        begin: 'Commencer',
        micro: "Plateforme IA pour apprendre mieux, pas seulement plus vite",
        titleA: 'Learning',
        titleB: 'Crafted for',
        titleC: 'Students',
        titleD: 'Not Machines',
        subtitle: 'Dirassa AI transforme les devoirs, examens et routines en parcours personnalisés pour les élèves marocains.',
        primary: 'Get started',
        secondary: 'Watch demo',
        metricA: ['150+', 'cours et exercices'],
        metricB: ['98%', 'satisfaction élèves'],
        impact: 'Analyse examens, devoirs et progrès en temps réel.',
        partners: ['Math', 'SVT', 'PC', 'Français', 'Arabe'],
    },
    ar: {
        dir: 'rtl',
        nav: [{ label: 'المميزات', dropdown: true }, { label: 'الطريقة' }, { label: 'المواد' }, { label: 'الأثمنة' }],
        login: 'دخول',
        begin: 'ابدأ',
        micro: 'منصة ذكاء اصطناعي للتعلم بعمق وليس بسرعة فقط',
        titleA: 'تعلم',
        titleB: 'مصمم',
        titleC: 'للطلبة',
        titleD: 'وليس للآلات',
        subtitle: 'Dirassa AI يحول الواجبات والامتحانات وروتين المراجعة إلى مسار شخصي للتلاميذ المغاربة.',
        primary: 'ابدأ الآن',
        secondary: 'شاهد العرض',
        metricA: ['+150', 'درس وتمرين'],
        metricB: ['98%', 'رضا التلاميذ'],
        impact: 'تحليل الامتحانات والواجبات والتقدم مباشرة.',
        partners: ['رياضيات', 'SVT', 'PC', 'فرنسية', 'عربية'],
    },
    en: {
        dir: 'ltr',
        nav: [{ label: 'Features', dropdown: true }, { label: 'How It Works' }, { label: 'Subjects' }, { label: 'Pricing' }],
        login: 'Log in',
        begin: 'Get Started',
        micro: 'AI learning platform for humans, not machines',
        titleA: 'Learning',
        titleB: 'Crafted for',
        titleC: 'Students',
        titleD: 'Not Machines',
        subtitle: 'Dirassa AI turns homework, exams and study routines into personalized learning journeys for Moroccan students.',
        primary: 'Get started',
        secondary: 'Watch demo',
        metricA: ['150+', 'lessons delivered'],
        metricB: ['98%', 'student satisfaction'],
        impact: 'Analyze exams, homework and progress in real time.',
        partners: ['Math', 'SVT', 'PC', 'French', 'Arabic'],
    },
};

const langOptions = [['fr', 'FR'], ['ar', 'AR'], ['en', 'EN']];

function NavPill({ item }) {
    return (
        <button className="flex items-center gap-1 rounded-lg px-4 py-2 text-xs font-medium text-white/70 transition-colors hover:bg-white/10 hover:text-white">
            {item.label}
            {item.dropdown && <ChevronDown size={13} />}
        </button>
    );
}

export default function Index({ auth }) {
    const [lang, setLang] = useState('fr');
    const [menuOpen, setMenuOpen] = useState(false);
    const t = languages[lang];

    return (
        <>
            <Head title={`Dirassa AI - ${t.titleA} ${t.titleB} ${t.titleC}`} />
            <main dir={t.dir} className="relative h-screen w-full overflow-hidden bg-[#020817] text-white">
                <video className="absolute inset-0 h-full w-full object-cover" autoPlay muted loop playsInline src={BG_VIDEO} />
                <div className="absolute inset-0 bg-[radial-gradient(circle_at_68%_40%,rgba(59,130,246,0.08),transparent_28%),linear-gradient(90deg,rgba(2,8,23,0.90),rgba(2,8,23,0.42)_42%,rgba(2,8,23,0.10))]" />
                <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(255,255,255,0.09)_1px,transparent_1px),linear-gradient(180deg,rgba(255,255,255,0.06)_1px,transparent_1px)] bg-[size:20vw_100%,100%_25vh] opacity-30" />
                <div className="absolute inset-x-0 bottom-0 h-48 bg-gradient-to-t from-[#020817] to-transparent" />

                <nav className="absolute left-0 right-0 top-0 z-30 flex items-center justify-between px-5 py-5 sm:px-8">
                    <a href="#" className="flex items-center gap-2 text-lg font-semibold tracking-tight">
                        <span className="grid h-8 w-8 place-items-center rounded-lg bg-blue-500 shadow-lg shadow-blue-500/40"><Infinity size={20} /></span>
                        <span>Dirassa AI</span>
                    </a>

                    <div className="liquid-glass hidden items-center gap-1 rounded-xl px-2 py-1.5 md:flex">
                        {t.nav.map(item => <NavPill item={item} key={item.label} />)}
                    </div>

                    <div className="hidden items-center gap-3 md:flex">
                        <div className="liquid-glass flex rounded-full p-1">
                            {langOptions.map(([key, label]) => (
                                <button className={`rounded-full px-3 py-1.5 text-xs font-semibold transition-colors ${lang === key ? 'bg-white text-black' : 'text-white/70 hover:text-white'}`} key={key} onClick={() => setLang(key)}>
                                    {label}
                                </button>
                            ))}
                        </div>
                        <Link className="liquid-glass rounded-full px-4 py-2.5 text-sm font-medium transition-colors hover:bg-white/5" href={route('login')}>{t.login}</Link>
                        <Link className="rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-black transition-colors hover:bg-blue-50" href={auth?.user ? route('dashboard') : route('register')}>{auth?.user ? 'Dashboard' : t.begin}</Link>
                    </div>

                    <button className="liquid-glass rounded-lg p-2 md:hidden" onClick={() => setMenuOpen(!menuOpen)}>{menuOpen ? <X size={18} /> : <Menu size={18} />}</button>
                </nav>

                {menuOpen && (
                    <div className="liquid-glass absolute left-4 right-4 top-[76px] z-40 rounded-2xl p-4 md:hidden">
                        {t.nav.map(item => <button className="flex w-full items-center justify-between rounded-xl px-4 py-3 text-sm text-white/80" key={item.label}>{item.label}{item.dropdown && <ChevronDown size={13} />}</button>)}
                        <div className="mt-3 flex gap-2 border-t border-white/10 pt-3">{langOptions.map(([key, label]) => <button className={`flex-1 rounded-full px-3 py-2 text-xs font-semibold ${lang === key ? 'bg-white text-black' : 'liquid-glass'}`} key={key} onClick={() => setLang(key)}>{label}</button>)}</div>
                    </div>
                )}

                <section className="relative z-20 flex h-full items-end px-5 pb-8 sm:px-8 lg:items-center lg:pb-0">
                    <div className="grid w-full grid-cols-1 items-end gap-8 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1fr)]">
                        <div className="max-w-4xl pb-6 lg:pb-0">
                            <div className="mb-7 flex items-center gap-3 text-xs text-white/70">
                                <span className="liquid-glass grid h-9 w-9 place-items-center rounded-full"><Globe2 size={17} /></span>
                                <span className="max-w-xs">{t.micro}</span>
                            </div>

                            <h1 className="max-w-4xl text-[13vw] font-light leading-[0.78] tracking-[-0.09em] text-white sm:text-7xl lg:text-[7.6vw]">
                                <span className="block">{t.titleA}</span>
                                <span className="block">{t.titleB}</span>
                                <span className="block">{t.titleC}</span>
                                <span className="block font-serif italic tracking-[-0.07em] text-blue-100/90">{t.titleD}</span>
                            </h1>

                            <p className="mt-7 max-w-xl text-sm leading-relaxed text-white/70 sm:text-base">{t.subtitle}</p>
                            <div className="mt-7 flex flex-wrap items-center gap-3">
                                <Link className="group inline-flex items-center gap-4 rounded-full bg-blue-500 px-5 py-3 text-sm font-semibold text-white shadow-2xl shadow-blue-500/30 transition-colors hover:bg-blue-400" href={route('register')}>
                                    {t.primary}
                                    <span className="grid h-9 w-9 place-items-center rounded-full bg-white text-blue-600 transition-transform group-hover:translate-x-1"><ArrowRight size={17} /></span>
                                </Link>
                                <button className="liquid-glass inline-flex items-center gap-2 rounded-full px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-white/5">
                                    <Play size={16} />
                                    {t.secondary}
                                </button>
                            </div>

                            <div className="mt-8 grid max-w-lg grid-cols-2 gap-3">
                                {[t.metricA, t.metricB].map(([value, label]) => (
                                    <div className="liquid-glass rounded-2xl px-4 py-4" key={label}>
                                        <div className="flex items-start justify-between gap-4">
                                            <p className="text-3xl font-light text-white sm:text-4xl">{value}</p>
                                            <Star className="text-blue-200" size={15} />
                                        </div>
                                        <p className="mt-5 text-xs text-white/55">{label}</p>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="hidden h-full items-end justify-end pb-8 lg:flex">
                            <div className="w-full max-w-md space-y-6 text-white/70">
                                <div className="ms-auto flex w-56 items-end gap-3">
                                    {[42, 72, 88, 58].map((height, index) => <div className="w-9 rounded-t-lg bg-blue-300/20" style={{ height: `${height}px` }} key={index} />)}
                                    <span className="pb-8 text-xs text-blue-100">+42%<br />Performance</span>
                                </div>
                                <div className="liquid-glass ms-auto rounded-3xl p-5">
                                    <p className="text-sm font-semibold text-white">Measure Real Impact</p>
                                    <p className="mt-2 text-xs leading-6">{t.impact}</p>
                                </div>
                                <div className="pt-20">
                                    <p className="mb-4 text-xs font-semibold text-white/80">Core Subjects</p>
                                    <div className="flex flex-wrap gap-5 text-xs font-semibold text-white/60">{t.partners.map(item => <span key={item}>✦ {item}</span>)}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </main>
        </>
    );
}
