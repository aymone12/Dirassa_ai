import { Head, Link } from '@inertiajs/react';
import { motion, useScroll, useTransform, useMotionValue, animate, useInView } from 'framer-motion';
import { useEffect, useRef, useState } from 'react';
import MagicRings from '../../Components/MagicRings';
import BorderGlow from '../../Components/BorderGlow';
import Ferrofluid from '../../Components/Ferrofluid';
import LanguageSwitcher from '../../Components/LanguageSwitcher';
import useI18n from '../../Hooks/useI18n';

const landingCopy = {
    fr: {
        nav: { platform: 'plateforme', features: 'fonctionnalités', pricing: 'tarifs', about: 'à propos', login: 'connexion', getStarted: 'commencer', dashboard: 'tableau de bord' },
        hero: {
            badge: 'approuvé par 65 000+ élèves au maroc',
            title1: 'maîtrise ton bac',
            title2: 'avec intelligence',
            subtitle: 'la première plateforme IA pensée pour les élèves marocains de terminale. parcours personnalisés, réponses instantanées et exercices adaptatifs pour chaque filière.',
            primary: 'commencer maintenant',
            secondary: 'explorer les cours',
        },
        stats: ['utilisateurs actifs', 'exercices ia', 'taux de réussite', 'support tuteur ia'],
        how: {
            title: 'de la confusion à la clarté',
            subtitle: 'notre méthode pilotée par l’ia simplifie les matières les plus difficiles en trois étapes.',
            steps: [
                { icon: 'upload_file', title: '1. importer & scanner', desc: 'importe tes notes manuscrites ou pages de cours. notre ia OCR numérise et comprend le contexte immédiatement.' },
                { icon: 'psychology', title: '2. analyse ia', desc: 'dirassa ai identifie les concepts clés, crée des résumés visuels et signale les pièges fréquents des examens.' },
                { icon: 'auto_awesome', title: '3. pratique personnalisée', desc: 'reçois des exercices adaptés à ton niveau pour progresser jusqu’à la maîtrise complète.', highlight: true },
            ],
        },
        ai: {
            badge: 'propulsé par une ia avancée',
            title: 'notre processus ia',
            subtitle: 'découvre comment nous transformons tes supports de cours en expérience d’apprentissage personnalisée.',
            engine: 'moteur ia',
            processor: 'processeur central',
            nodes: ['scan photo', 'traitement ocr', 'pratique adaptative', 'analyse des concepts', 'résumés intelligents', 'planning personnalisé'],
        },
        features: [
            { icon: 'psychology', title: 'tuteur ia contextuel', desc: 'notre tuteur ne donne pas seulement la réponse. il t’accompagne dans la logique pour comprendre réellement.', delay: 0.1 },
            { icon: 'edit_note', title: 'résumés intelligents', desc: 'transforme de longs chapitres en fiches essentielles avec points clés, définitions et cartes mémoire.', delay: 0.25 },
            { icon: 'monitoring', title: 'statistiques en temps réel', desc: 'vois exactement les chapitres prêts pour l’examen national et ceux qui demandent plus de pratique.', delay: 0.4 },
        ],
        storiesTitle: 'des élèves comme toi',
        stories: [
            { quote: 'J’avais des difficultés en maths jusqu’à ce que j’utilise le tuteur IA de Dirassa. Les explications sont plus claires que mes anciens cours particuliers.', name: 'Anas K.', school: 'Lycée Moulay Youssef, 18.5/20 Bac', avatar: '/images/testimonials/anas.png' },
            { quote: 'Le scanner de notes me sauve du temps. Je photographie le tableau et il crée un guide structuré avec définitions et exercices.', name: 'Salma B.', school: 'Lycée Descartes, 17.2/20 Bac', avatar: '/images/testimonials/salma.png' },
            { quote: 'Enfin une plateforme qui comprend vraiment le programme marocain. Les questions probables étaient très proches de l’examen.', name: 'Omar L.', school: 'Institution Annis, 19.1/20 Bac', avatar: '/images/testimonials/omar.png' },
        ],
        pricing: {
            title: 'investis dans ton avenir',
            subtitle: 'des plans accessibles conçus pour le contexte des élèves marocains.',
            recommended: 'recommandé',
            currency: 'mad',
            period: '/ mois',
            cards: [
                { planId: 'free', type: 'entrée', name: 'gratuit', price: '0', features: ['5 questions ia par jour', 'accès à 10 modules standards', 'classement communautaire'], button: 'commencer gratuitement', delay: 0.1 },
                { planId: 'pro', type: 'standard', name: 'pro', price: '79', features: ['accès ia illimité', 'tous les cours et modules', 'planning adaptatif', '50 scans de notes par mois'], button: 'débloquer le potentiel', recommended: true, delay: 0.2 },
                { planId: 'premium', type: 'complet', name: 'premium', price: '149', features: ['tout le plan pro', 'scans illimités', 'support prioritaire', 'mode hors ligne'], button: 'passer premium', delay: 0.3 },
            ],
        },
        cta: {
            title: 'prêt à réussir ton examen national ?',
            subtitle: 'rejoins les élèves qui transforment leurs résultats avec l’ia. ton histoire de réussite commence aujourd’hui.',
            button: 'créer un compte gratuit',
        },
        footer: {
            description: 'nous aidons la nouvelle génération marocaine à réussir grâce à une éducation intelligente et accessible.',
            language: 'langue',
            platform: 'plateforme',
            platformLinks: ['comment ça marche', 'bibliothèque de cours', 'logique du tuteur ia', 'plans tarifaires'],
            subjects: 'matières',
            support: 'légal & support',
            supportLinks: ['politique de confidentialité', 'conditions d’utilisation', 'support étudiant', 'partenariats institutionnels'],
            copyright: '© 2024 dirassa ai. tous droits réservés. développé à casablanca.',
            bottom: ['cookies', 'sécurité', 'accessibilité'],
        },
    },
    ar: {
        nav: { platform: 'المنصة', features: 'المميزات', pricing: 'الأسعار', about: 'حولنا', login: 'تسجيل الدخول', getStarted: 'ابدأ الآن', dashboard: 'لوحة التحكم' },
        hero: {
            badge: 'يثق بنا أكثر من 65,000 تلميذ في المغرب',
            title1: 'أتقن الباكالوريا',
            title2: 'بذكاء',
            subtitle: 'أول منصة ذكاء اصطناعي موجهة لتلاميذ الباكالوريا في المغرب. مسارات تعلم شخصية، إجابات فورية، وتمارين تتكيف مع مستواك.',
            primary: 'ابدأ التعلم الآن',
            secondary: 'استكشف الدروس',
        },
        stats: ['مستخدم نشط', 'تمرين بالذكاء الاصطناعي', 'نسبة النجاح', 'دعم المعلم الذكي'],
        how: {
            title: 'من الحيرة إلى الوضوح',
            subtitle: 'طريقتنا المدعومة بالذكاء الاصطناعي تبسط أصعب المواد في ثلاث خطوات.',
            steps: [
                { icon: 'upload_file', title: '1. ارفع وامسح', desc: 'ارفع ملاحظاتك أو صفحات الدرس. تقوم تقنية OCR بفهم المحتوى بسرعة.' },
                { icon: 'psychology', title: '2. تحليل ذكي', desc: 'تحدد Dirassa AI المفاهيم الأساسية وتنشئ ملخصات وتبرز أخطاء الامتحانات الشائعة.' },
                { icon: 'auto_awesome', title: '3. تدريب شخصي', desc: 'احصل على تمارين مناسبة لمستواك وتتدرج حسب أدائك حتى الإتقان.', highlight: true },
            ],
        },
        ai: {
            badge: 'مدعوم بذكاء اصطناعي متقدم',
            title: 'طريقة عمل الذكاء الاصطناعي',
            subtitle: 'شاهد كيف نحول موادك الدراسية إلى تجربة تعلم شخصية.',
            engine: 'محرك الذكاء الاصطناعي',
            processor: 'المعالج الأساسي',
            nodes: ['مسح الصور', 'معالجة OCR', 'تدريب تكيفي', 'تحليل المفاهيم', 'ملخصات ذكية', 'تخطيط دراسي شخصي'],
        },
        features: [
            { icon: 'psychology', title: 'مساعد ذكي حسب السياق', desc: 'لا يقدم المساعد الإجابة فقط، بل يشرح لك المنطق خطوة بخطوة حتى تفهم.', delay: 0.1 },
            { icon: 'edit_note', title: 'ملخصات ذكية', desc: 'حوّل الفصول الطويلة إلى ملخصات مركزة مع أهم المفاهيم والتعاريف.', delay: 0.25 },
            { icon: 'monitoring', title: 'إحصائيات فورية', desc: 'اعرف الفصول التي أتقنتها والفصول التي تحتاج إلى تدريب إضافي قبل الامتحان.', delay: 0.4 },
        ],
        storiesTitle: 'من تلاميذ مثلك',
        stories: [
            { quote: 'كنت أجد صعوبة في الرياضيات حتى استعملت مساعد Dirassa AI. الشرح واضح ومنظم.', name: 'أنس ك.', school: 'ثانوية مولاي يوسف، باك 18.5/20', avatar: '/images/testimonials/anas.png' },
            { quote: 'ماسح الملاحظات رائع. أصور السبورة فيحولها إلى ملخص وتمارين منظمة.', name: 'سلمى ب.', school: 'ثانوية ديكارت، باك 17.2/20', avatar: '/images/testimonials/salma.png' },
            { quote: 'أخيرا منصة تفهم البرنامج المغربي. الأسئلة المتوقعة كانت قريبة جدا من الامتحان.', name: 'عمر ل.', school: 'مؤسسة أنيس، باك 19.1/20', avatar: '/images/testimonials/omar.png' },
        ],
        pricing: {
            title: 'استثمر في مستقبلك',
            subtitle: 'خطط مناسبة ومصممة لسياق التلميذ المغربي.',
            recommended: 'موصى به',
            currency: 'درهم',
            period: '/ شهر',
            cards: [
                { planId: 'free', type: 'بداية', name: 'مجاني', price: '0', features: ['5 أسئلة ذكاء اصطناعي يوميا', 'الوصول إلى 10 وحدات', 'ترتيب المجتمع'], button: 'ابدأ مجانا', delay: 0.1 },
                { planId: 'pro', type: 'قياسي', name: 'pro', price: '79', features: ['وصول غير محدود للمساعد', 'كل الدروس والوحدات', 'تخطيط دراسي ذكي', '50 مسح ملاحظات شهريا'], button: 'افتح قدراتك كاملة', recommended: true, delay: 0.2 },
                { planId: 'premium', type: 'كامل', name: 'premium', price: '149', features: ['كل مزايا pro', 'مسح غير محدود', 'دعم أولوية', 'وضع بدون إنترنت'], button: 'احصل على premium', delay: 0.3 },
            ],
        },
        cta: {
            title: 'هل أنت مستعد للتفوق في الامتحان الوطني؟',
            subtitle: 'انضم إلى التلاميذ الذين حسّنوا نتائجهم بالذكاء الاصطناعي. قصة نجاحك تبدأ اليوم.',
            button: 'إنشاء حساب مجاني',
        },
        footer: {
            description: 'نساعد الجيل المغربي الجديد على النجاح من خلال تعليم ذكي وسهل الوصول.',
            language: 'اللغة',
            platform: 'المنصة',
            platformLinks: ['كيف تعمل', 'مكتبة الدروس', 'منطق المساعد الذكي', 'خطط الأسعار'],
            subjects: 'المواد',
            support: 'القانون والدعم',
            supportLinks: ['سياسة الخصوصية', 'شروط الخدمة', 'دعم التلاميذ', 'شراكات المؤسسات'],
            copyright: '© 2024 dirassa ai. جميع الحقوق محفوظة. تم التطوير في الدار البيضاء.',
            bottom: ['الكوكيز', 'الأمان', 'إمكانية الوصول'],
        },
    },
    en: {
        nav: { platform: 'platform', features: 'features', pricing: 'pricing', about: 'about', login: 'login', getStarted: 'get started', dashboard: 'dashboard' },
        hero: {
            badge: 'trusted by 65,000+ students across morocco',
            title1: 'master your bac',
            title2: 'with intelligence',
            subtitle: 'the first ai-powered platform tailored for moroccan terminale students. personalized learning paths, instant answers, and adaptive practice for every track.',
            primary: 'start learning now',
            secondary: 'explore courses',
        },
        stats: ['active users', 'ai exercises', 'pass rate', 'ai tutor support'],
        how: {
            title: 'from confusion to clarity',
            subtitle: 'our ai-driven process simplifies the most complex subjects in three simple steps.',
            steps: [
                { icon: 'upload_file', title: '1. upload & scan', desc: 'upload your handwritten notes or textbook pages. our ocr ai digitizes and understands the context instantly.' },
                { icon: 'psychology', title: '2. ai analysis', desc: 'dirassa ai identifies key concepts, creates visual summaries, and highlights common exam pitfalls.' },
                { icon: 'auto_awesome', title: '3. personalized practice', desc: 'receive exercises that adapt in difficulty based on your performance, ensuring total mastery.', highlight: true },
            ],
        },
        ai: {
            badge: 'powered by advanced ai',
            title: 'our ai process',
            subtitle: 'watch how we transform your study materials into personalized learning experiences.',
            engine: 'ai engine',
            processor: 'core processor',
            nodes: ['photo scan', 'ocr processing', 'adaptive practice', 'concept analysis', 'smart summaries', 'personalized study plan'],
        },
        features: [
            { icon: 'psychology', title: 'contextual ai tutor', desc: "our tutor doesn't just give answers. it guides you through the logic so you truly understand.", delay: 0.1 },
            { icon: 'edit_note', title: 'smart summaries', desc: 'convert long chapters into essential summaries with key points, definitions, and flashcards.', delay: 0.25 },
            { icon: 'monitoring', title: 'real-time analytics', desc: "see exactly which exam chapters you're ready for and where you need more practice.", delay: 0.4 },
        ],
        storiesTitle: 'from students like you',
        stories: [
            { quote: "i was struggling with math until i used dirassa's ai tutor. the explanations are clearer than private tutoring.", name: 'Anas K.', school: 'Lycée Moulay Youssef, 18.5/20 Bac', avatar: '/images/testimonials/anas.png' },
            { quote: "the notes scanner is a lifesaver. i photograph my teacher's board and it creates a structured guide instantly.", name: 'Salma B.', school: 'Lycée Descartes, 17.2/20 Bac', avatar: '/images/testimonials/salma.png' },
            { quote: 'finally a platform that understands the moroccan curriculum. the predicted questions were very close to the exam.', name: 'Omar L.', school: 'Institution Annis, 19.1/20 Bac', avatar: '/images/testimonials/omar.png' },
        ],
        pricing: {
            title: 'invest in your future',
            subtitle: 'affordable plans designed for the moroccan student context.',
            recommended: 'recommended',
            currency: 'mad',
            period: '/ mo',
            cards: [
                { planId: 'free', type: 'entry', name: 'free', price: '0', features: ['5 ai tutor questions / day', 'access to 10 standard modules', 'community leaderboard'], button: 'start for free', delay: 0.1 },
                { planId: 'pro', type: 'standard', name: 'pro', price: '79', features: ['unlimited ai tutor access', 'all courses & modules', 'adaptive study planner', '50 notes scans per month'], button: 'unlock full potential', recommended: true, delay: 0.2 },
                { planId: 'premium', type: 'complete', name: 'premium', price: '149', features: ['everything in pro', 'unlimited notes scanning', 'priority support', 'offline access mode'], button: 'get premium access', delay: 0.3 },
            ],
        },
        cta: {
            title: 'ready to ace your national exam?',
            subtitle: 'join the students who have transformed their grades with ai. your success story starts today.',
            button: 'create your free account',
        },
        footer: {
            description: 'empowering the next generation of moroccan excellence through accessible, intelligent education.',
            language: 'language',
            platform: 'platform',
            platformLinks: ['how it works', 'course library', 'ai tutor logic', 'pricing plans'],
            subjects: 'subjects',
            support: 'legal & support',
            supportLinks: ['privacy policy', 'terms of service', 'student support', 'institutional partnerships'],
            copyright: '© 2024 dirassa ai. all rights reserved. developed in casablanca.',
            bottom: ['cookies', 'security', 'accessibility'],
        },
    },
};

export default function Index({ auth }) {
    const { locale, dir } = useI18n();
    const copy = landingCopy[locale] ?? landingCopy.fr;
    const [scrolled, setScrolled] = useState(false);
    const [menuOpen, setMenuOpen] = useState(false);

    useEffect(() => {
        const handleScroll = () => {
            setScrolled(window.scrollY > 50);
        };
        window.addEventListener('scroll', handleScroll);
        return () => window.removeEventListener('scroll', handleScroll);
    }, []);

    return (
        <>
            <Head title="Dirassa AI — Master Your Bac" />
            <style>{`
                body {
                    background-color: #070707;
                    color: #e0e2ec;
                    scroll-behavior: smooth;
                }
                .glass-card {
                    background: rgba(20, 20, 24, 0.8);
                    backdrop-filter: blur(12px);
                    border: 1px solid rgba(255, 255, 255, 0.07);
                    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                }
                .glass-card:hover {
                    border-color: rgba(45, 143, 255, 0.4);
                    transform: translateY(-4px);
                }
                .blue-glow {
                    background: radial-gradient(circle, rgba(26, 111, 207, 0.1) 0%, rgba(26, 111, 207, 0) 70%);
                }
                .marquee {
                    display: flex;
                    overflow: hidden;
                    user-select: none;
                    gap: 4rem;
                    mask-image: linear-gradient(to right, transparent, black 15%, black 85%, transparent);
                    -webkit-mask-image: linear-gradient(to right, transparent, black 15%, black 85%, transparent);
                }
                .marquee-content {
                    flex-shrink: 0;
                    display: flex;
                    justify-content: space-around;
                    min-width: 100%;
                    gap: 4rem;
                    animation: scroll 40s linear infinite;
                }
                @keyframes scroll {
                    from { transform: translateX(0); }
                    to { transform: translateX(calc(-100% - 4rem)); }
                }
                .material-symbols-outlined {
                    font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
                }
                .feature-card-wrapper {
                    perspective: 1000px;
                }
                .feature-card {
                    transition: transform 0.1s ease-out;
                    transform-style: preserve-3d;
                    background: rgba(28, 32, 39, 0.6);
                    backdrop-filter: blur(24px);
                    border: 1px solid rgba(255, 255, 255, 0.05);
                    box-shadow: inset 0 0 20px rgba(255, 255, 255, 0.02);
                }
                .feature-card::before {
                    content: '';
                    position: absolute;
                    inset: 0;
                    background: radial-gradient(
                        600px circle at var(--mouse-x, -1000px) var(--mouse-y, -1000px),
                        rgba(45, 143, 255, 0.15),
                        transparent 40%
                    );
                    z-index: 0;
                    pointer-events: none;
                    opacity: 0;
                    transition: opacity 0.5s;
                }
                .feature-card:hover::before {
                    opacity: 1;
                }
                .icon-float {
                    animation: float 4s ease-in-out infinite;
                }
                @keyframes float {
                    0%, 100% { transform: translateY(0); }
                    50% { transform: translateY(-8px); }
                }
                .neural-node {
                    background: rgba(13, 17, 23, 0.9);
                    border: 1px solid rgba(45, 143, 255, 0.2);
                    border-radius: 12px;
                    padding: 0.75rem 1rem;
                    position: absolute;
                    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
                    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5), 0 0 15px rgba(45, 143, 255, 0.05);
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    z-index: 20;
                    width: fit-content;
                    min-width: 160px;
                }
                .neural-node:hover {
                    border-color: rgba(45, 143, 255, 0.6);
                    box-shadow: 0 0 25px rgba(45, 143, 255, 0.2);
                    transform: translateY(-4px) scale(1.02);
                }
                .neural-node .icon-box {
                    width: 32px;
                    height: 32px;
                    border-radius: 8px;
                    background: rgba(45, 143, 255, 0.1);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border: 1px solid rgba(45, 143, 255, 0.2);
                }
                .central-core {
                    width: 100px;
                    height: 100px;
                    border-radius: 50%;
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 30;
                }
                .core-inner {
                    width: 60px;
                    height: 60px;
                    background: #0b0e15;
                    border: 2px solid #2d8fff;
                    border-radius: 16px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    box-shadow: 0 0 30px rgba(45, 143, 255, 0.6);
                    animation: pulse-core 3s infinite ease-in-out;
                }
                @keyframes pulse-core {
                    0%, 100% { box-shadow: 0 0 20px rgba(45, 143, 255, 0.4); transform: scale(1); }
                    50% { box-shadow: 0 0 40px rgba(45, 143, 255, 0.8); transform: scale(1.05); }
                }
                .floating-node {
                    animation: node-float 6s infinite ease-in-out;
                }
                @keyframes node-float {
                    0%, 100% { transform: translateY(0); }
                    50% { transform: translateY(-12px); }
                }
                .svg-connections {
                    position: absolute;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    pointer-events: none;
                    z-index: 10;
                }
                .connection-line {
                    fill: none;
                    stroke: rgba(45, 143, 255, 0.15);
                    strokeWidth: 1.5;
                    strokeDasharray: 4 4;
                    animation: flow 20s linear infinite;
                }
                @keyframes flow {
                    to { strokeDashoffset: -100; }
                }
                .deep-glow {
                    background: radial-gradient(circle at center, rgba(45, 143, 255, 0.08) 0%, transparent 70%);
                }
                .nav-link {
                    position: relative;
                }
                .nav-link::after {
                    content: '';
                    position: absolute;
                    bottom: -2px;
                    left: 0;
                    width: 0;
                    height: 1px;
                    background: #2D8FFF;
                    transition: width 0.3s ease;
                }
                .nav-link:hover::after {
                    width: 100%;
                }
            `}</style>
            
            <div dir={dir} className="font-body-md text-body-md overflow-x-hidden bg-surface">
                {/* Navigation */}
                <header className="fixed top-0 left-0 right-0 z-50 flex justify-center w-full px-4 md:px-0">
                    <nav className={`w-full bg-surface/0 backdrop-blur-0 transition-all duration-300 h-20 flex items-center ${scrolled ? 'mt-4 max-w-[900px] left-1/2 rounded-full border border-white/10 bg-surface/85 shadow-2xl backdrop-blur-xl' : 'max-w-container-max'}`}>
                        <div className="w-full px-gutter flex items-center justify-between">
                            {/* Logo */}
                            <div className="flex-shrink-0">
                                <Link className="font-logo font-bold text-3xl lowercase text-white flex items-center gap-3 tracking-tight" href="/">
                                    <img src="/images/logo.png" alt="Dirassa AI Logo" className="h-10 w-auto object-contain" />
                                    dirassa ai
                                </Link>
                            </div>
                            
                            {/* Desktop Links */}
                            <div className="hidden lg:flex items-center gap-10 absolute left-1/2 -translate-x-1/2">
                                <a className="nav-link text-on-surface-variant hover:text-on-surface text-sm lowercase transition-colors font-nav font-medium" href="#how-it-works">{copy.nav.platform}</a>
                                <a className="nav-link text-on-surface-variant hover:text-on-surface text-sm lowercase transition-colors font-nav font-medium" href="#features">{copy.nav.features}</a>
                                <a className="nav-link text-on-surface-variant hover:text-on-surface text-sm lowercase transition-colors font-nav font-medium" href="#pricing">{copy.nav.pricing}</a>
                                <a className="nav-link text-on-surface-variant hover:text-on-surface text-sm lowercase transition-colors font-nav font-medium" href="#">{copy.nav.about}</a>
                            </div>
                            
                            {/* Right Actions */}
                            <div className="hidden md:flex items-center gap-4">
                                {auth?.user ? (
                                    <Link className="px-6 py-2.5 bg-brand-primary text-white rounded-full font-nav font-bold text-sm hover:brightness-110 hover:shadow-[0_0_20px_-5px_rgba(45,143,255,0.4)] active:scale-95 transition-all lowercase" href={route('dashboard')}>{copy.nav.dashboard}</Link>
                                ) : (
                                    <>
                                        <Link className="px-5 py-2 text-on-surface-variant hover:text-on-surface text-sm transition-colors lowercase font-nav font-medium" href={route('login')}>{copy.nav.login}</Link>
                                        <Link className="px-6 py-2.5 bg-brand-primary text-white rounded-full font-nav font-bold text-sm hover:brightness-110 hover:shadow-[0_0_20px_-5px_rgba(45,143,255,0.4)] active:scale-95 transition-all lowercase" href={route('register')}>{copy.nav.getStarted}</Link>
                                    </>
                                )}
                            </div>
                            
                            {/* Mobile Toggle */}
                            <button className="lg:hidden p-2 text-on-surface-variant hover:text-on-surface transition-colors" onClick={() => setMenuOpen(!menuOpen)}>
                                <span className="material-symbols-outlined text-2xl">{menuOpen ? 'close' : 'menu'}</span>
                            </button>
                        </div>
                    </nav>
                </header>
                
                {/* Mobile Menu Overlay */}
                {menuOpen && (
                    <motion.div 
                        initial={{ opacity: 0, y: -20 }}
                        animate={{ opacity: 1, y: 0 }}
                        className="absolute top-24 left-4 right-4 bg-surface-container border border-white/5 rounded-2xl p-6 shadow-2xl z-40 lg:hidden"
                    >
                        <div className="flex flex-col gap-6">
                            <a className="text-on-surface-variant hover:text-primary text-lg lowercase py-2 border-b border-white/5 font-nav font-medium" href="#how-it-works" onClick={() => setMenuOpen(false)}>{copy.nav.platform}</a>
                            <a className="text-on-surface-variant hover:text-primary text-lg lowercase py-2 border-b border-white/5 font-nav font-medium" href="#features" onClick={() => setMenuOpen(false)}>{copy.nav.features}</a>
                            <a className="text-on-surface-variant hover:text-primary text-lg lowercase py-2 border-b border-white/5 font-nav font-medium" href="#pricing" onClick={() => setMenuOpen(false)}>{copy.nav.pricing}</a>
                            <a className="text-on-surface-variant hover:text-primary text-lg lowercase py-2 border-b border-white/5 font-nav font-medium" href="#" onClick={() => setMenuOpen(false)}>{copy.nav.about}</a>
                            <div className="flex flex-col gap-4 mt-4">
                                {auth?.user ? (
                                    <Link className="w-full py-4 bg-brand-primary text-white text-center rounded-xl font-nav font-bold lowercase" href={route('dashboard')}>{copy.nav.dashboard}</Link>
                                ) : (
                                    <>
                                        <Link className="w-full py-3 text-on-surface-variant hover:text-on-surface text-center font-nav font-medium lowercase" href={route('login')}>{copy.nav.login}</Link>
                                        <Link className="w-full py-4 bg-brand-primary text-white text-center rounded-xl font-nav font-bold lowercase" href={route('register')}>{copy.nav.getStarted}</Link>
                                    </>
                                )}
                            </div>
                        </div>
                    </motion.div>
                )}

                {/* Hero Section */}
                <section className="relative flex min-h-dvh items-center justify-center overflow-hidden pt-28 sm:pt-32">
                    <div className="absolute inset-0 z-0">
                        <video autoPlay loop muted playsInline className="w-full h-full object-cover opacity-40">
                            <source src="/videos/hero-bg.mp4" type="video/mp4" />
                        </video>
                        <div className="absolute inset-0 bg-gradient-to-b from-surface via-surface/60 to-surface"></div>
                    </div>
                    <div className="absolute left-1/2 top-1/2 z-10 h-[min(62.5rem,130vw)] w-[min(62.5rem,130vw)] -translate-x-1/2 -translate-y-1/2 blue-glow pointer-events-none"></div>
                    
                    <motion.div 
                        initial={{ opacity: 0, y: 30 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.8, ease: "easeOut" }}
                        className="relative z-20 flex w-full max-w-container-max flex-col items-center px-[clamp(1rem,4vw,1.5rem)] text-center"
                    >
                        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 border border-primary/20 text-primary font-label-sm text-xs mb-8 lowercase">
                            <span className="relative flex h-2 w-2">
                                <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                                <span className="relative inline-flex rounded-full h-2 w-2 bg-primary"></span>
                            </span>
                            {copy.hero.badge}
                        </div>
                        
                        <h1 className="mb-8 font-hero-display text-[clamp(2.6rem,8vw,6rem)] leading-none tracking-tight">
                            <span className="block">{copy.hero.title1}</span>
                            <span className="block text-primary">{copy.hero.title2}</span>
                        </h1>
                        
                        <p className="mb-12 max-w-2xl font-body-lg text-fluid-base text-on-surface-variant lowercase sm:text-body-lg">
                            {copy.hero.subtitle}
                        </p>
                        
                        <div className="flex flex-col sm:flex-row gap-4 mb-12">
                            <Link href={auth?.user ? route('dashboard') : route('register')} className="px-8 py-4 bg-[#2D8FFF] text-white rounded-xl font-nav font-bold text-base hover:brightness-110 hover:shadow-[0_0_30px_-5px_rgba(45,143,255,0.5)] active:scale-95 transition-all flex items-center justify-center gap-2 lowercase">
                                {copy.hero.primary} <span className="material-symbols-outlined">arrow_forward</span>
                            </Link>
                            <a href="#how-it-works" className="px-8 py-4 bg-surface-container border border-white/10 text-center rounded-xl font-nav font-bold text-base hover:bg-surface-container-high transition-all lowercase">
                                {copy.hero.secondary}
                            </a>
                        </div>
                        
                        <motion.div 
                            initial={{ opacity: 0, y: 20 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ delay: 0.5, duration: 1 }}
                            className="mt-4 grid w-full max-w-4xl grid-cols-2 gap-6 sm:gap-8 md:grid-cols-4 xl:gap-12"
                        >
                            <div className="flex flex-col items-center justify-center text-center">
                                <div className="mb-1 font-hero-display text-[clamp(1.75rem,4vw,2.25rem)] text-primary">
                                    <AnimatedCounter from={0} to={65} suffix="k+" />
                                </div>
                                <div className="text-on-surface-variant font-label-sm lowercase mt-1">{copy.stats[0]}</div>
                            </div>
                            <div className="flex flex-col items-center justify-center text-center">
                                <div className="mb-1 font-hero-display text-[clamp(1.75rem,4vw,2.25rem)] text-primary">
                                    <AnimatedCounter from={0} to={300} suffix="k+" />
                                </div>
                                <div className="text-on-surface-variant font-label-sm lowercase mt-1">{copy.stats[1]}</div>
                            </div>
                            <div className="flex flex-col items-center justify-center text-center">
                                <div className="mb-1 font-hero-display text-[clamp(1.75rem,4vw,2.25rem)] text-primary">
                                    <AnimatedCounter from={0} to={98} suffix="%" />
                                </div>
                                <div className="text-on-surface-variant font-label-sm lowercase mt-1">{copy.stats[2]}</div>
                            </div>
                            <div className="flex flex-col items-center justify-center text-center">
                                <div className="mb-1 font-hero-display text-[clamp(1.75rem,4vw,2.25rem)] text-primary">
                                    <AnimatedCounter from={0} to={24} suffix="/7" />
                                </div>
                                <div className="text-on-surface-variant font-label-sm lowercase mt-1">{copy.stats[3]}</div>
                            </div>
                        </motion.div>
                    </motion.div>
                </section>

                {/* Logo Marquee */}
                <div className="py-12 bg-surface-container-lowest border-y border-white/5 overflow-hidden">
                    <div className="marquee">
                        <div className="marquee-content">
                            <span className="text-2xl font-bold opacity-30 lowercase">lycée moulay youssef</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">lycée lalla aicha</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">groupe scolaire la résidence</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">lycée descartes</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">lycée technique mohammedia</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">institution annis</span>
                        </div>
                        <div aria-hidden="true" className="marquee-content">
                            <span className="text-2xl font-bold opacity-30 lowercase">lycée moulay youssef</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">lycée lalla aicha</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">groupe scolaire la résidence</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">lycée descartes</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">lycée technique mohammedia</span>
                            <span className="text-2xl font-bold opacity-30 lowercase">institution annis</span>
                        </div>
                    </div>
                </div>

                {/* How it Works Section */}
                <section className="py-32 px-gutter max-w-container-max mx-auto" id="how-it-works">
                    <motion.div 
                        initial={{ opacity: 0, y: 20 }}
                        whileInView={{ opacity: 1, y: 0 }}
                        viewport={{ once: true }}
                        className="text-center mb-24"
                    >
                        <h2 className="font-headline-lg text-4xl md:text-5xl lowercase mb-4">{copy.how.title}</h2>
                        <p className="text-on-surface-variant max-w-xl mx-auto lowercase">{copy.how.subtitle}</p>
                    </motion.div>
                    
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-16 relative">
                        {copy.how.steps.map((step, i) => (
                            <motion.div 
                                key={i}
                                initial={{ opacity: 0, y: 30 }}
                                whileInView={{ opacity: 1, y: 0 }}
                                viewport={{ once: true }}
                                transition={{ delay: i * 0.2 }}
                                className="relative z-10 flex flex-col items-center text-center"
                            >
                                <div className={`w-20 h-20 rounded-2xl flex items-center justify-center text-primary mb-8 shadow-xl ${step.highlight ? 'bg-primary-container/20 border border-primary/30' : 'bg-surface-container border border-white/10'}`}>
                                    <span className="material-symbols-outlined text-4xl">{step.icon}</span>
                                </div>
                                <h3 className="font-headline-md text-2xl mb-4 lowercase">{step.title}</h3>
                                <p className="text-on-surface-variant lowercase">{step.desc}</p>
                            </motion.div>
                        ))}
                    </div>
                </section>

                {/* AI Architecture Section */}
                <section className="relative min-h-[clamp(40rem,75vh,50rem)] overflow-hidden bg-surface py-20 sm:py-28 xl:py-32" id="ai-architecture">
                    <div className="absolute inset-0 deep-glow pointer-events-none"></div>
                    <div className="max-w-container-max mx-auto px-gutter relative z-10">
                        <motion.div 
                            initial={{ opacity: 0, y: 20 }}
                            whileInView={{ opacity: 1, y: 0 }}
                            viewport={{ once: true }}
                            className="text-center mb-24"
                        >
                            <div className="inline-flex items-center px-4 py-1 rounded-full bg-brand-primary/10 border border-brand-primary/20 text-brand-primary font-label-sm text-xs mb-6 lowercase">
                                {copy.ai.badge}
                            </div>
                            <h2 className="font-headline-lg text-5xl md:text-6xl mb-6">{copy.ai.title}</h2>
                            <p className="text-on-surface-variant text-lg max-w-2xl mx-auto">{copy.ai.subtitle}</p>
                        </motion.div>
                        
                        <NeuralMap copy={copy.ai} />
                    </div>
                </section>

                {/* Features Grid */}
                <section className="py-32 px-gutter max-w-container-max mx-auto relative overflow-visible" id="features">
                    <div className="absolute left-1/2 top-1/2 -z-10 h-[min(37.5rem,90vw)] w-[min(50rem,120vw)] -translate-x-1/2 -translate-y-1/2 rounded-full bg-primary/5 blur-[120px] pointer-events-none"></div>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10">
                        {copy.features.map((feature, i) => (
                            <FeatureCard key={i} feature={feature} />
                        ))}
                    </div>
                </section>

                {/* Student Success Stories */}
                <section className="py-32 bg-surface-container-low">
                    <div className="max-w-container-max mx-auto px-gutter">
                        <motion.h2 
                            initial={{ opacity: 0, y: 20 }}
                            whileInView={{ opacity: 1, y: 0 }}
                            viewport={{ once: true }}
                            className="font-headline-lg text-4xl text-center lowercase mb-16"
                        >
                            {copy.storiesTitle}
                        </motion.h2>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
                            {copy.stories.map((story, i) => (
                                <motion.div 
                                    key={i}
                                    initial={{ opacity: 0, y: 30 }}
                                    whileInView={{ opacity: 1, y: 0 }}
                                    viewport={{ once: true }}
                                    transition={{ delay: i * 0.2 }}
                                    className="flex min-h-[260px] flex-col p-8 bg-surface rounded-2xl border border-white/5 text-on-surface-variant"
                                >
                                    <p className="italic leading-relaxed">"{story.quote}"</p>
                                    <div className="mt-auto flex items-center gap-4 pt-8 not-italic">
                                        <img
                                            src={story.avatar}
                                            alt={story.name}
                                            className="h-12 w-12 rounded-full border border-white/10 object-cover shadow-[0_0_20px_-8px_rgba(45,143,255,0.7)]"
                                            loading="lazy"
                                        />
                                        <div>
                                            <div className="font-bold text-on-surface text-sm lowercase">{story.name}</div>
                                            <div className="text-xs lowercase">{story.school}</div>
                                        </div>
                                    </div>
                                </motion.div>
                            ))}
                        </div>
                    </div>
                </section>

                {/* Pricing Section */}
                <section className="py-32 bg-surface relative" id="pricing">
                    <div className="max-w-container-max mx-auto px-gutter relative z-10">
                        <motion.div 
                            initial={{ opacity: 0, y: 20 }}
                            whileInView={{ opacity: 1, y: 0 }}
                            viewport={{ once: true }}
                            className="text-center mb-20"
                        >
                            <h2 className="font-headline-lg text-4xl md:text-5xl lowercase">{copy.pricing.title}</h2>
                            <p className="text-on-surface-variant mt-4 lowercase">{copy.pricing.subtitle}</p>
                        </motion.div>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
                            {copy.pricing.cards.map((plan) => (
                                <PricingCard key={plan.planId} {...plan} auth={auth} labels={copy.pricing} />
                            ))}
                        </div>
                    </div>
                </section>

                {/* CTA Section */}
                <section className="relative flex min-h-[clamp(30rem,65vh,37.5rem)] items-center justify-center overflow-hidden py-20 sm:py-32">
                    <div className="absolute inset-0 z-0 opacity-60">
                        <MagicRings
                            color="#2D8FFF"
                            colorTwo="#a7c8ff"
                            ringCount={5}
                            speed={1.5}
                            attenuation={8}
                            lineThickness={2}
                            baseRadius={0.2}
                            radiusStep={0.15}
                            scaleRate={0.1}
                            opacity={0.8}
                            blur={0}
                            noiseAmount={0.05}
                            rotation={0}
                            ringGap={1.2}
                            followMouse={true}
                            mouseInfluence={0.1}
                            hoverScale={1.1}
                            parallax={0.03}
                            clickBurst={true}
                        />
                    </div>
                    <div className="absolute inset-0 bg-gradient-to-b from-surface via-transparent to-surface pointer-events-none z-0"></div>
                    
                    <motion.div 
                        initial={{ opacity: 0, scale: 0.9 }}
                        whileInView={{ opacity: 1, scale: 1 }}
                        viewport={{ once: true }}
                        className="max-w-4xl mx-auto px-gutter text-center relative z-10"
                    >
                        <h2 className="font-hero-display text-5xl mb-6 lowercase">{copy.cta.title}</h2>
                        <p className="text-body-lg text-on-surface-variant mb-10 lowercase max-w-2xl mx-auto">{copy.cta.subtitle}</p>
                        <Link href={route('register')} className="px-8 py-4 bg-[#2D8FFF] text-white rounded-xl font-nav font-bold text-base hover:brightness-110 hover:shadow-[0_0_30px_-5px_rgba(45,143,255,0.5)] active:scale-95 transition-all lowercase inline-block">
                            {copy.cta.button}
                        </Link>
                    </motion.div>
                </section>

                {/* Footer */}
                <footer className="bg-surface-container-lowest border-t border-white/5 py-20">
                    <div className="max-w-container-max mx-auto px-gutter">
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-16">
                            <div className="flex flex-col gap-6">
                                <span className="font-logo font-bold text-3xl text-white lowercase flex items-center gap-3 tracking-tight">
                                    <img src="/images/logo.png" alt="Dirassa AI Logo" className="h-10 w-auto object-contain" />
                                    dirassa ai
                                </span>
                                <p className="text-sm text-on-surface-variant lowercase">{copy.footer.description}</p>
                                <div className="flex flex-col items-start gap-4">
                                    <div>
                                        <p className="mb-2 text-[11px] font-bold uppercase tracking-[0.2em] text-on-surface-variant">{copy.footer.language}</p>
                                        <LanguageSwitcher variant="footer" />
                                    </div>
                                    <div className="flex gap-4">
                                    <a className="w-8 h-8 rounded-full bg-white/5 flex items-center justify-center hover:text-primary transition-colors" href="#"><span className="material-symbols-outlined text-sm">share</span></a>
                                    <a className="w-8 h-8 rounded-full bg-white/5 flex items-center justify-center hover:text-primary transition-colors" href="#"><span className="material-symbols-outlined text-sm">mail</span></a>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <h4 className="font-bold mb-6 lowercase">{copy.footer.platform}</h4>
                                <ul className="flex flex-col gap-4 text-sm text-on-surface-variant lowercase font-nav font-medium">
                                    {copy.footer.platformLinks.map((link) => (
                                        <li key={link}><a className="hover:text-primary transition-colors" href="#">{link}</a></li>
                                    ))}
                                </ul>
                            </div>
                            <div>
                                <h4 className="font-bold mb-6 lowercase font-nav">{copy.footer.subjects}</h4>
                                <ul className="flex flex-col gap-4 text-sm text-on-surface-variant lowercase font-nav font-medium">
                                    <li><a className="hover:text-primary transition-colors" href="#">mathématiques sm-a/b</a></li>
                                    <li><a className="hover:text-primary transition-colors" href="#">physique-chimie</a></li>
                                    <li><a className="hover:text-primary transition-colors" href="#">sciences de la vie et terre</a></li>
                                    <li><a className="hover:text-primary transition-colors" href="#">philosophie</a></li>
                                </ul>
                            </div>
                            <div>
                                <h4 className="font-bold mb-6 lowercase font-nav">{copy.footer.support}</h4>
                                <ul className="flex flex-col gap-4 text-sm text-on-surface-variant lowercase font-nav font-medium">
                                    {copy.footer.supportLinks.map((link) => (
                                        <li key={link}><a className="hover:text-primary transition-colors" href="#">{link}</a></li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                        <div className="pt-8 border-t border-white/5 flex flex-col md:flex-row justify-between items-center gap-4">
                            <p className="text-xs text-on-surface-variant lowercase">{copy.footer.copyright}</p>
                            <div className="flex gap-8 text-xs text-on-surface-variant lowercase">
                                {copy.footer.bottom.map((link) => (
                                    <a key={link} href="#">{link}</a>
                                ))}
                            </div>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}

// Subcomponents

function AnimatedCounter({ from = 0, to, duration = 2.5, suffix = '' }) {
    const ref = useRef(null);
    const inView = useInView(ref, { once: true, margin: "-100px" });
    const count = useMotionValue(from);
    const rounded = useTransform(count, (latest) => Math.round(latest) + suffix);

    useEffect(() => {
        if (inView) {
            const controls = animate(count, to, { duration: duration, ease: "easeOut" });
            return controls.stop;
        }
    }, [inView, count, to, duration]);

    return <motion.span ref={ref}>{rounded}</motion.span>;
}

function FeatureCard({ feature }) {
    const cardRef = useRef(null);

    const handleMouseMove = (e) => {
        if (!cardRef.current) return;
        const rect = cardRef.current.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        cardRef.current.style.setProperty('--mouse-x', `${x}px`);
        cardRef.current.style.setProperty('--mouse-y', `${y}px`);
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        const rotateX = (y - centerY) / 15;
        const rotateY = (centerX - x) / 15;
        cardRef.current.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
    };

    const handleMouseLeave = () => {
        if (!cardRef.current) return;
        cardRef.current.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
    };

    return (
        <motion.div 
            initial={{ opacity: 0, y: 30 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            transition={{ delay: feature.delay, duration: 0.7 }}
            className="feature-card-wrapper"
        >
            <div 
                ref={cardRef}
                onMouseMove={handleMouseMove}
                onMouseLeave={handleMouseLeave}
                className="feature-card h-full p-10 rounded-3xl relative overflow-hidden group"
            >
                <div className="relative z-10">
                    <div className="w-16 h-16 rounded-2xl bg-primary/10 border border-primary/20 flex items-center justify-center mb-8 icon-float">
                        <span className="material-symbols-outlined text-primary text-4xl">{feature.icon}</span>
                    </div>
                    <h3 className="text-2xl font-bold mb-4 tracking-tight lowercase text-on-surface">{feature.title}</h3>
                    <p className="text-on-surface-variant/80 leading-relaxed lowercase">{feature.desc}</p>
                </div>
                <div className="absolute inset-px rounded-3xl border border-white/5 pointer-events-none"></div>
            </div>
        </motion.div>
    );
}

function PricingCard({ planId, type, name, price, features, button, recommended, delay, auth, labels }) {
    const getPlanHref = () => {
        if (planId === 'free') {
            return auth?.user ? route('dashboard') : route('register');
        }

        if (auth?.user) {
            return route('billing.intent', planId);
        }

        return route('register', { plan: planId });
    };

    return (
        <motion.div 
            initial={{ opacity: 0, y: 30 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            transition={{ delay, duration: 0.5 }}
            className={`flex h-full flex-col ${recommended ? 'relative xl:scale-[1.03] z-10' : ''}`}
        >
            <BorderGlow
                className="h-full flex-grow"
                backgroundColor={recommended ? "rgba(24, 28, 34, 0.8)" : "rgba(20, 20, 24, 0.8)"}
                glowColor={recommended ? "210 100 60" : "268 100 76"}
                colors={recommended ? ['#38bdf8', '#3b82f6', '#2563eb'] : ['#c084fc', '#f472b6', '#38bdf8']}
                borderRadius={24}
                animated={true}
            >
                <div className={`p-10 flex flex-col h-full ${recommended ? 'shadow-[0_0_50px_-12px_rgba(45,143,255,0.3)]' : ''}`}>
                    {recommended && (
                        <div className="absolute -top-4 left-1/2 -translate-x-1/2 bg-[#2D8FFF] text-white px-4 py-1 rounded-full text-xs font-bold uppercase z-20">{labels.recommended}</div>
                    )}
                    <div className="mb-8">
                        <span className={`text-[10px] uppercase tracking-widest font-bold ${recommended ? 'text-[#2D8FFF]' : 'text-on-surface-variant'}`}>{type}</span>
                        <h3 className="text-3xl font-hero-display mt-2 lowercase">{name}</h3>
                        <div className="mt-4 flex items-baseline">
                            <span className="text-4xl font-hero-display">{price}</span>
                            <span className="text-on-surface-variant ml-2">{labels.currency} {price !== "0" && labels.period}</span>
                        </div>
                    </div>
                    <ul className="flex flex-col gap-5 mb-10 flex-grow">
                        {features.map((feat, i) => (
                            <li key={i} className={`flex items-center gap-3 text-sm ${recommended ? '' : 'text-on-surface-variant'}`}>
                                <span className={`material-symbols-outlined text-xl ${recommended ? 'text-[#2D8FFF]' : 'text-primary'}`}>check_circle</span> 
                                {feat}
                            </li>
                        ))}
                    </ul>
                    <Link
                        href={getPlanHref()}
                        className={`w-full py-4 rounded-xl font-bold transition-all lowercase text-center block ${recommended ? 'bg-[#2D8FFF] text-white hover:brightness-110 shadow-lg shadow-[#2D8FFF]/20' : 'border border-white/20 text-on-surface hover:bg-white/5'}`}
                    >
                        {button}
                    </Link>
                </div>
            </BorderGlow>
        </motion.div>
    );
}

function NeuralMap({ copy }) {
    const svgRef = useRef(null);
    const coreRef = useRef(null);
    const containerRef = useRef(null);
    const [paths, setPaths] = useState([]);

    const nodes = [
        { icon: 'add_a_photo', label: copy.nodes[0], style: { top: '15%', left: '10%', animationDelay: '0s' } },
        { icon: 'document_scanner', label: copy.nodes[1], style: { top: '45%', left: '5%', animationDelay: '-1.5s' } },
        { icon: 'bolt', label: copy.nodes[2], style: { top: '75%', left: '10%', animationDelay: '-3s' } },
        { icon: 'analytics', label: copy.nodes[3], style: { top: '15%', right: '10%', animationDelay: '-0.7s' } },
        { icon: 'summarize', label: copy.nodes[4], style: { top: '45%', right: '5%', animationDelay: '-2.2s' } },
        { icon: 'person_pin', label: copy.nodes[5], style: { top: '75%', right: '10%', animationDelay: '-4s' } },
    ];

    useEffect(() => {
        const updateLines = () => {
            if (!svgRef.current || !coreRef.current || !containerRef.current) return;
            
            const svgRect = svgRef.current.getBoundingClientRect();
            const coreRect = coreRef.current.getBoundingClientRect();
            const centerX = coreRect.left + coreRect.width / 2 - svgRect.left;
            const centerY = coreRect.top + coreRect.height / 2 - svgRect.top;

            const nodeEls = containerRef.current.querySelectorAll('.neural-node');
            const newPaths = Array.from(nodeEls).map(node => {
                const nodeRect = node.getBoundingClientRect();
                const nodeX = nodeRect.left + nodeRect.width / 2 - svgRect.left;
                const nodeY = nodeRect.top + nodeRect.height / 2 - svgRect.top;

                const cpX = (centerX + nodeX) / 2;
                const cpY = centerY; 

                return `M ${centerX} ${centerY} Q ${cpX} ${cpY} ${nodeX} ${nodeY}`;
            });
            
            setPaths(newPaths);
        };

        const interval = setInterval(updateLines, 100);
        window.addEventListener('resize', updateLines);
        
        return () => {
            clearInterval(interval);
            window.removeEventListener('resize', updateLines);
        };
    }, []);

    return (
        <div className="relative w-full h-[500px] mx-auto max-w-5xl" id="neural-map-container" ref={containerRef}>
            <svg className="svg-connections" id="connections-svg" preserveAspectRatio="none" viewBox="0 0 1000 500" ref={svgRef}>
                {paths.map((d, i) => (
                    <path key={i} className="connection-line" d={d} />
                ))}
            </svg>
            
            <div className="central-core" ref={coreRef}>
                <div className="absolute inset-[-60px] z-0 rounded-full overflow-hidden opacity-90" style={{ maskImage: 'radial-gradient(circle, black 30%, transparent 70%)', WebkitMaskImage: 'radial-gradient(circle, black 30%, transparent 70%)' }}>
                    <Ferrofluid
                        colors={['#2D8FFF', '#00D4FF', '#a7c8ff']}
                        speed={0.5}
                        scale={1}
                        turbulence={1}
                        fluidity={0.1}
                        rimWidth={0.2}
                        sharpness={3}
                        shimmer={1}
                        glow={2}
                        flowDirection="down"
                        opacity={1}
                        mouseInteraction={true}
                        mouseStrength={1}
                        mouseRadius={0.3}
                    />
                </div>
                <div className="core-inner relative z-10">
                    <span className="font-logo text-brand-primary text-2xl font-bold">{'< >'}</span>
                </div>
                <div className="absolute -bottom-12 left-1/2 -translate-x-1/2 text-center w-full whitespace-nowrap">
                    <p className="text-white font-bold text-sm tracking-widest uppercase">{copy.engine}</p>
                    <p className="text-brand-primary text-[10px] uppercase font-bold opacity-70 tracking-widest mt-1">{copy.processor}</p>
                </div>
            </div>
            
            {nodes.map((node, i) => (
                <div key={i} className="neural-node floating-node" style={node.style}>
                    <div className="icon-box"><span className="material-symbols-outlined text-brand-primary text-lg">{node.icon}</span></div>
                    <span>{node.label}</span>
                </div>
            ))}
        </div>
    );
}
