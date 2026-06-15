// resources/js/utils/subjectColor.js - Single source of truth for subject colors.

export const SUBJECT_COLORS = {
    SVT: {
        text: '#0F766E',
        bg: '#CCFBF1',
        border: '#99F6E4',
        dot: '#0F766E',
        classes: 'border-[#99F6E4] bg-[#CCFBF1] text-[#0F766E]',
        dotClass: 'bg-[#0F766E]',
    },
    PC: {
        text: '#7C3AED',
        bg: '#EDE9FE',
        border: '#DDD6FE',
        dot: '#7C3AED',
        classes: 'border-[#DDD6FE] bg-[#EDE9FE] text-[#7C3AED]',
        dotClass: 'bg-[#7C3AED]',
    },
    Math: {
        text: '#1D4ED8',
        bg: '#DBEAFE',
        border: '#BFDBFE',
        dot: '#1D4ED8',
        classes: 'border-[#BFDBFE] bg-[#DBEAFE] text-[#1D4ED8]',
        dotClass: 'bg-[#1D4ED8]',
    },
    Français: {
        text: '#BE185D',
        bg: '#FCE7F3',
        border: '#FBCFE8',
        dot: '#BE185D',
        classes: 'border-[#FBCFE8] bg-[#FCE7F3] text-[#BE185D]',
        dotClass: 'bg-[#BE185D]',
    },
    Arabe: {
        text: '#B45309',
        bg: '#FEF3C7',
        border: '#FDE68A',
        dot: '#B45309',
        classes: 'border-[#FDE68A] bg-[#FEF3C7] text-[#B45309]',
        dotClass: 'bg-[#B45309]',
    },
    Anglais: {
        text: '#15803D',
        bg: '#DCFCE7',
        border: '#BBF7D0',
        dot: '#15803D',
        classes: 'border-[#BBF7D0] bg-[#DCFCE7] text-[#15803D]',
        dotClass: 'bg-[#15803D]',
    },
    Philo: {
        text: '#4338CA',
        bg: '#E0E7FF',
        border: '#C7D2FE',
        dot: '#4338CA',
        classes: 'border-[#C7D2FE] bg-[#E0E7FF] text-[#4338CA]',
        dotClass: 'bg-[#4338CA]',
    },
};

export function normalizeSubject(subject) {
    if (!subject) return 'SVT';

    const value = String(subject).trim().toLowerCase();
    const aliases = {
        svt: 'SVT',
        pc: 'PC',
        physique: 'PC',
        chimie: 'PC',
        'physique-chimie': 'PC',
        math: 'Math',
        maths: 'Math',
        mathematiques: 'Math',
        mathématiques: 'Math',
        francais: 'Français',
        français: 'Français',
        arabe: 'Arabe',
        anglais: 'Anglais',
        philo: 'Philo',
        philosophie: 'Philo',
    };

    return aliases[value] ?? subject;
}

export function getSubjectColor(subject) {
    return SUBJECT_COLORS[normalizeSubject(subject)] ?? {
        text: '#6B7280',
        bg: '#F3F4F6',
        border: '#E5E7EB',
        dot: '#6B7280',
        classes: 'border-gray-200 bg-gray-100 text-gray-600',
        dotClass: 'bg-gray-500',
    };
}
