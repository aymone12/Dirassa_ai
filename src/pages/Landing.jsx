import React, { useEffect, useRef, useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import {
    Bar,
    BarChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
} from 'recharts';
import {
    IconArrowDown,
    IconBrandInstagram,
    IconBrandTwitter,
    IconBrandYoutube,
    IconBook2,
    IconBrain,
    IconCalendarStats,
    IconChartBar,
    IconCheck,
    IconChevronDown,
    IconMenu2,
    IconPlayerPlay,
    IconTargetArrow,
    IconTrophy,
    IconX,
} from '@tabler/icons-react';
import { fadeUp, scaleIn, staggerContainer } from '../utils/animations.js';

const navLinks = ['Courses', 'Study Plan', 'Leaderboard', 'AI Tutor'];

const heroWords = 'Give Your Studies the Platform They Deserve'.split(' ');

const chartData = [
    { day: 'Mon', hours: 2.5 },
    { day: 'Tue', hours: 3.8 },
    { day: 'Wed', hours: 2.9 },
    { day: 'Thu', hours: 4.4 },
    { day: 'Fri', hours: 3.2 },
    { day: 'Sat', hours: 5.1 },
    { day: 'Sun', hours: 4.7 },
];

const courses = [
    { title: 'Mathematics', progress: 82, color: 'amber' },
    { title: 'SVT', progress: 68, color: 'teal' },
    { title: 'Physique Chimie', progress: 74, color: 'purple' },
];

const features = [
    {
        icon: IconBrain,
        title: 'AI Homework Help',
        description: 'Step-by-step explanations that teach the method, not just the answer.',
    },
    {
        icon: IconCalendarStats,
        title: 'Smart Study Plans',
        description: 'Adaptive weekly plans based on your level, exams, and weak chapters.',
    },
    {
        icon: IconTrophy,
        title: 'Gamified Points',
        description: 'Earn points, protect streaks, and turn daily revision into momentum.',
    },
    {
        icon: IconBook2,
        title: 'Course Library',
        description: 'Moroccan curriculum lessons for Math, SVT, PC, languages, and more.',
    },
    {
        icon: IconTargetArrow,
        title: 'Exam Prep',
        description: 'Practice exam-style questions with timed sessions and instant review.',
    },
    {
        icon: IconChartBar,
        title: 'Leaderboard',
        description: 'Compete with classmates and climb rankings across your city or school.',
    },
];

const pricingPlans = [
    {
        name: 'Free',
        price: '0 MAD',
        description: 'For students starting their learning routine.',
        features: ['Basic AI tutor access', '20 exercises per week', 'Course progress tracking'],
        cta: 'Start Free',
    },
    {
        name: 'Pro',
        price: '14 MAD',
        period: '/month',
        description: 'The best plan for consistent revision.',
        badge: 'Most Popular',
        highlighted: true,
        features: ['Unlimited AI homework help', 'Smart study plans', 'Leaderboard access', 'Exam prep mode'],
        cta: 'Choose Pro',
    },
    {
        name: 'Premium',
        price: '29 MAD',
        period: '/month',
        description: 'For students preparing serious goals.',
        features: ['Everything in Pro', 'Advanced analytics', 'Priority AI tutor', 'Parent progress reports'],
        cta: 'Go Premium',
    },
];

const faqs = [
    {
        question: 'Is Dirasati aligned with the Moroccan curriculum?',
        answer: 'Yes. The platform is designed around Moroccan subjects, school levels, and exam preparation patterns.',
    },
    {
        question: 'Can I use it for Math, SVT, and Physique Chimie?',
        answer: 'Absolutely. Dirasati supports Math, SVT, PC, languages, and an expanding library of school and university topics.',
    },
    {
        question: 'Does the AI tutor explain in Arabic or French?',
        answer: 'Yes. Students can learn in Arabic, French, English, and simplified explanations suited to Moroccan learners.',
    },
    {
        question: 'Is there a free plan?',
        answer: 'Yes. Basic access is free forever, with optional upgrades for unlimited practice and advanced study tools.',
    },
    {
        question: 'Can parents track progress?',
        answer: 'Premium features include progress insights designed to help parents understand study habits and improvement.',
    },
    {
        question: 'Do I need a credit card to start?',
        answer: 'No. You can create a free account and begin learning without adding payment details.',
    },
];

function StarIcon() {
    return (
        <svg className="logo-star" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 2.5l2.42 6.62L21.5 12l-7.08 2.88L12 21.5l-2.42-6.62L2.5 12l7.08-2.88L12 2.5z" />
        </svg>
    );
}

function Navbar() {
    const [isOpen, setIsOpen] = useState(false);
    const [hasScrolled, setHasScrolled] = useState(false);

    useEffect(() => {
        const handleScroll = () => setHasScrolled(window.scrollY > 12);
        handleScroll();
        window.addEventListener('scroll', handleScroll);
        return () => window.removeEventListener('scroll', handleScroll);
    }, []);

    return (
        <motion.header
            className="navbar"
            initial={{ y: -24, opacity: 0 }}
            animate={{ y: 0, opacity: 1 }}
            transition={{ duration: 0.7, ease: [0.34, 1.56, 0.64, 1] }}
        >
            <div className="navbar__inner">
                <a className="navbar__logo" href="#hero" aria-label="Dirasati home">
                    <StarIcon />
                    <span>Dirasati</span>
                </a>

                <nav className="navbar__links" aria-label="Main navigation">
                    {navLinks.map((link) => (
                        <a key={link} href={`#${link.toLowerCase().replaceAll(' ', '-')}`}>
                            {link}
                        </a>
                    ))}
                </nav>

                <div className="navbar__actions">
                    <a className="btn btn--ghost btn--small" href="#sign-in">Sign In</a>
                    <a className="btn btn--amber btn--small" href="#pricing">Start Free</a>
                </div>

                <button
                    className="navbar__menu"
                    type="button"
                    aria-label="Open navigation menu"
                    aria-expanded={isOpen}
                    onClick={() => setIsOpen((current) => !current)}
                >
                    {isOpen ? <IconX size={22} /> : <IconMenu2 size={22} />}
                </button>
            </div>

            <AnimatePresence>
                {hasScrolled && (
                    <motion.div
                        className="navbar__border"
                        initial={{ scaleX: 0, opacity: 0 }}
                        animate={{ scaleX: 1, opacity: 1 }}
                        exit={{ scaleX: 0, opacity: 0 }}
                        transition={{ duration: 0.35 }}
                    />
                )}
            </AnimatePresence>

            <AnimatePresence>
                {isOpen && (
                    <motion.nav
                        className="mobile-drawer"
                        initial={{ opacity: 0, y: -18, height: 0 }}
                        animate={{ opacity: 1, y: 0, height: 'auto' }}
                        exit={{ opacity: 0, y: -18, height: 0 }}
                        transition={{ duration: 0.28 }}
                    >
                        {navLinks.map((link) => (
                            <a
                                key={link}
                                href={`#${link.toLowerCase().replaceAll(' ', '-')}`}
                                onClick={() => setIsOpen(false)}
                            >
                                {link}
                            </a>
                        ))}
                        <a className="btn btn--ghost" href="#sign-in">Sign In</a>
                        <a className="btn btn--amber" href="#pricing">Start Free</a>
                    </motion.nav>
                )}
            </AnimatePresence>
        </motion.header>
    );
}

function Hero() {
    return (
        <section className="hero" id="hero">
            <div className="mesh-gradient" aria-hidden="true" />
            <div className="floating-orb floating-orb--amber" aria-hidden="true" />
            <div className="floating-orb floating-orb--teal" aria-hidden="true" />
            <div className="floating-orb floating-orb--purple" aria-hidden="true" />

            <div className="hero__content">
                <motion.h1 className="hero__title">
                    {heroWords.map((word, index) => (
                        <motion.span
                            key={word}
                            initial={{ opacity: 0, x: -20 }}
                            animate={{ opacity: 1, x: 0 }}
                            transition={{ delay: index * 0.1, duration: 0.6, ease: [0.22, 1, 0.36, 1] }}
                        >
                            {word}
                        </motion.span>
                    ))}
                </motion.h1>

                <motion.p
                    className="hero__subtitle"
                    initial={{ opacity: 0, y: 22 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ delay: 0.7, duration: 0.7 }}
                >
                    AI-powered tutoring for Moroccan students â€” Math, SVT, PC and more
                </motion.p>

                <motion.div
                    className="hero__buttons"
                    initial={{ opacity: 0, y: 22 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ delay: 0.9, duration: 0.7 }}
                >
                    <a className="btn btn--amber btn--large" href="#pricing">Start Learning Free</a>
                    <a className="btn btn--ghost btn--large" href="#demo">
                        <IconPlayerPlay size={20} />
                        Watch Demo
                    </a>
                </motion.div>

                <motion.div
                    className="trust-badges"
                    initial={{ opacity: 0, y: 18 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ delay: 1.05, duration: 0.7 }}
                >
                    <span>500+ Exercises</span>
                    <i />
                    <span>AI Tutor 24/7</span>
                    <i />
                    <span>Moroccan Curriculum</span>
                </motion.div>
            </div>

            <motion.a
                className="scroll-indicator"
                href="#courses"
                aria-label="Scroll to dashboard preview"
                animate={{ y: [0, 12, 0] }}
                transition={{ duration: 1.6, repeat: Infinity, ease: 'easeInOut' }}
            >
                <IconArrowDown size={24} />
            </motion.a>
        </section>
    );
}

function DashboardPreview() {
    const headingRef = useRef(null);
    const mockupRef = useRef(null);
    const headingInView = useInView(headingRef, { once: true, margin: '-80px' });
    const mockupInView = useInView(mockupRef, { once: true, margin: '-80px' });

    return (
        <section className="section dashboard-section" id="courses">
            <motion.div
                ref={headingRef}
                className="section-heading section-heading--center"
                variants={fadeUp}
                initial="initial"
                animate={headingInView ? 'animate' : 'initial'}
            >
                <span className="eyebrow">Dashboard Preview</span>
                <h2>Everything you need in one place</h2>
            </motion.div>

            <motion.div
                ref={mockupRef}
                className="browser-frame"
                variants={scaleIn}
                initial="initial"
                animate={mockupInView ? 'animate' : 'initial'}
            >
                <div className="browser-frame__chrome">
                    <div className="browser-dots" aria-hidden="true">
                        <span />
                        <span />
                        <span />
                    </div>
                    <div className="browser-url">app.dirasati.ma/dashboard</div>
                </div>

                <div className="dashboard-mockup">
                    <aside className="mock-sidebar">
                        <strong>Dirasati</strong>
                        <a className="active" href="#courses">Overview</a>
                        <a href="#study-plan">Study Plan</a>
                        <a href="#ai-tutor">AI Tutor</a>
                        <a href="#leaderboard">Leaderboard</a>
                    </aside>

                    <div className="mock-main">
                        <div className="mock-header">
                            <div>
                                <span>Welcome back, Sara</span>
                                <h3>Ready for today's revision?</h3>
                            </div>
                            <div className="mock-avatar">S</div>
                        </div>

                        <div className="stats-grid">
                            <div>
                                <span>Points</span>
                                <strong>2450</strong>
                            </div>
                            <div>
                                <span>Rank</span>
                                <strong>#12</strong>
                            </div>
                            <div>
                                <span>Streak</span>
                                <strong>7 days</strong>
                            </div>
                        </div>

                        <div className="mock-content-grid">
                            <div className="chart-card">
                                <span>Weekly study hours</span>
                                <ResponsiveContainer width="100%" height={210}>
                                    <BarChart data={chartData}>
                                        <XAxis dataKey="day" axisLine={false} tickLine={false} tick={{ fill: '#6B6B7A', fontSize: 12 }} />
                                        <Tooltip
                                            cursor={{ fill: 'rgba(245,166,35,0.08)' }}
                                            contentStyle={{
                                                background: '#111118',
                                                border: '1px solid rgba(255,255,255,0.08)',
                                                borderRadius: 12,
                                                color: '#F0EEE8',
                                            }}
                                        />
                                        <Bar dataKey="hours" radius={[10, 10, 4, 4]} fill="#F5A623" />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>

                            <div className="progress-list">
                                <span>Course progress</span>
                                {courses.map((course) => (
                                    <div className="course-progress" key={course.title}>
                                        <div>
                                            <strong>{course.title}</strong>
                                            <small>{course.progress}%</small>
                                        </div>
                                        <i className={`course-progress__bar course-progress__bar--${course.color}`}>
                                            <b style={{ width: `${course.progress}%` }} />
                                        </i>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </motion.div>
        </section>
    );
}

function FeaturesGrid() {
    const ref = useRef(null);
    const isInView = useInView(ref, { once: true, margin: '-80px' });

    return (
        <section className="section" id="study-plan" ref={ref}>
            <div className="section-heading">
                <span className="eyebrow">Features</span>
                <h2>Build a better student, faster.</h2>
            </div>

            <motion.div
                className="features-grid"
                initial="initial"
                animate={isInView ? 'animate' : 'initial'}
                variants={staggerContainer}
            >
                {features.map(({ icon: Icon, title, description }) => (
                    <motion.article
                        className="feature-card"
                        key={title}
                        variants={fadeUp}
                    >
                        <Icon size={32} stroke={1.7} />
                        <h3>{title}</h3>
                        <p>{description}</p>
                    </motion.article>
                ))}
            </motion.div>
        </section>
    );
}

function AnimatedCounter({ value, suffix = '' }) {
    const ref = useRef(null);
    const isInView = useInView(ref, { once: true, margin: '-80px' });
    const spring = useSpring(0, { stiffness: 100, damping: 30 });
    const [display, setDisplay] = useState(0);

    useEffect(() => {
        const unsubscribe = spring.on('change', (latest) => setDisplay(Math.round(latest)));
        return unsubscribe;
    }, [spring]);

    useEffect(() => {
        if (isInView) {
            spring.set(value);
        }
    }, [isInView, spring, value]);

    return (
        <strong ref={ref}>
            {new Intl.NumberFormat().format(display)}
            {suffix}
        </strong>
    );
}

function SocialProof() {
    return (
        <section className="stats-section" id="leaderboard">
            <div className="stats-section__glow" aria-hidden="true" />
            <div className="stats-grid-large">
                <div>
                    <AnimatedCounter value={2000} suffix="+" />
                    <span>Students</span>
                </div>
                <div>
                    <AnimatedCounter value={10000} suffix="+" />
                    <span>Exercises Solved</span>
                </div>
                <div>
                    <AnimatedCounter value={98} suffix="%" />
                    <span>Pass Rate</span>
                </div>
            </div>
            <blockquote>
                "Dirasati m'a aide a organiser mes revisions du Bac. L'IA explique clairement les exercices et je sais toujours quoi travailler ensuite."
                <cite>â€” Yassine, etudiant a Casablanca</cite>
            </blockquote>
        </section>
    );
}

function Pricing() {
    return (
        <section className="section" id="pricing">
            <div className="section-heading section-heading--center">
                <span className="eyebrow">Pricing</span>
                <h2>Choose your learning speed.</h2>
            </div>

            <div className="pricing-grid">
                {pricingPlans.map((plan) => (
                    <article className={`pricing-card ${plan.highlighted ? 'pricing-card--highlighted' : ''}`} key={plan.name}>
                        {plan.badge && <span className="pricing-badge">{plan.badge}</span>}
                        <h3>{plan.name}</h3>
                        <p>{plan.description}</p>
                        <div className="price">
                            {plan.price}
                            {plan.period && <small>{plan.period}</small>}
                        </div>
                        <ul>
                            {plan.features.map((feature) => (
                                <li key={feature}>
                                    <IconCheck size={18} />
                                    {feature}
                                </li>
                            ))}
                        </ul>
                        <a className={`btn ${plan.highlighted ? 'btn--amber' : 'btn--ghost'}`} href="#final-cta">
                            {plan.cta}
                        </a>
                    </article>
                ))}
            </div>
        </section>
    );
}

function FAQ() {
    const [openIndex, setOpenIndex] = useState(0);

    return (
        <section className="section faq-section" id="ai-tutor">
            <div className="section-heading">
                <span className="eyebrow">FAQ</span>
                <h2>Questions before you start?</h2>
            </div>

            <div className="faq-list">
                {faqs.map((item, index) => {
                    const isOpen = openIndex === index;

                    return (
                        <div className="faq-item" key={item.question}>
                            <button type="button" onClick={() => setOpenIndex(isOpen ? -1 : index)}>
                                <span>{item.question}</span>
                                <motion.span animate={{ rotate: isOpen ? 180 : 0 }} transition={{ duration: 0.24 }}>
                                    <IconChevronDown size={22} />
                                </motion.span>
                            </button>
                            <AnimatePresence initial={false}>
                                {isOpen && (
                                    <motion.div
                                        className="faq-answer"
                                        initial={{ height: 0, opacity: 0 }}
                                        animate={{ height: 'auto', opacity: 1 }}
                                        exit={{ height: 0, opacity: 0 }}
                                        transition={{ duration: 0.28 }}
                                    >
                                        <p>{item.answer}</p>
                                    </motion.div>
                                )}
                            </AnimatePresence>
                        </div>
                    );
                })}
            </div>
        </section>
    );
}

function FinalCTA() {
    const ref = useRef(null);
    const isInView = useInView(ref, { once: true, margin: '-80px' });

    return (
        <section className="final-cta" id="final-cta">
            <motion.div
                ref={ref}
                variants={fadeUp}
                initial="initial"
                animate={isInView ? 'animate' : 'initial'}
            >
                <h2>Start building your future, today.</h2>
                <a className="btn btn--amber btn--large" href="#sign-up">Create Free Account</a>
                <p>No credit card required â€” Free forever for basic access</p>
            </motion.div>
        </section>
    );
}

function Footer() {
    return (
        <footer className="footer">
            <div className="footer__grid">
                <div>
                    <a className="navbar__logo" href="#hero">
                        <StarIcon />
                        <span>Dirasati</span>
                    </a>
                    <p>AI-powered learning for ambitious Moroccan students.</p>
                </div>
                <div>
                    <h4>Platform</h4>
                    <a href="#courses">Courses</a>
                    <a href="#study-plan">Study Plan</a>
                    <a href="#leaderboard">Leaderboard</a>
                    <a href="#ai-tutor">AI Tutor</a>
                </div>
                <div>
                    <h4>Subjects</h4>
                    <a href="#courses">Mathematics</a>
                    <a href="#courses">SVT</a>
                    <a href="#courses">Physique Chimie</a>
                    <a href="#courses">Languages</a>
                </div>
                <div>
                    <h4>Support</h4>
                    <a href="#ai-tutor">Help Center</a>
                    <a href="#pricing">Pricing</a>
                    <a href="#contact">Contact</a>
                    <a href="#privacy">Privacy</a>
                </div>
            </div>

            <div className="footer__bottom">
                <span>Â© {new Date().getFullYear()} Dirasati. All rights reserved.</span>
                <div className="social-links" aria-label="Social links">
                    <a href="#twitter" aria-label="Twitter">
                        <IconBrandTwitter size={20} />
                    </a>
                    <a href="#instagram" aria-label="Instagram">
                        <IconBrandInstagram size={20} />
                    </a>
                    <a href="#youtube" aria-label="YouTube">
                        <IconBrandYoutube size={20} />
                    </a>
                </div>
            </div>
        </footer>
    );
}

export default function Landing() {
    return (
        <div className="landing-page">
            <Navbar />
            <main>
                <Hero />
                <DashboardPreview />
                <FeaturesGrid />
                <SocialProof />
                <Pricing />
                <FAQ />
                <FinalCTA />
            </main>
            <Footer />
        </div>
    );
}



