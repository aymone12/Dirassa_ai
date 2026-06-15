// resources/js/animations/variants.js - Shared Framer Motion animation variants.

export const pageVariants = {
    initial: { opacity: 0, y: 20 },
    animate: {
        opacity: 1,
        y: 0,
        transition: { duration: 0.3, ease: 'easeOut' },
    },
    exit: {
        opacity: 0,
        y: 12,
        transition: { duration: 0.2, ease: 'easeIn' },
    },
};

export const containerVariants = {
    initial: {},
    animate: {
        transition: { staggerChildren: 0.08 },
    },
};

export const cardVariants = {
    initial: { opacity: 0, y: 18 },
    animate: {
        opacity: 1,
        y: 0,
        transition: { duration: 0.28, ease: 'easeOut' },
    },
};

export const modalVariants = {
    initial: { opacity: 0, scale: 0.95 },
    animate: {
        opacity: 1,
        scale: 1,
        transition: { duration: 0.2, ease: 'easeOut' },
    },
    exit: {
        opacity: 0,
        scale: 0.95,
        transition: { duration: 0.15, ease: 'easeIn' },
    },
};

export const correctVariants = {
    animate: {
        scale: [1, 1.05, 1],
        transition: { duration: 0.4 },
    },
};

export const wrongVariants = {
    animate: {
        x: [0, -8, 8, -8, 8, 0],
        transition: { duration: 0.5 },
    },
};

export const onboardingStepVariants = {
    enter: { opacity: 0, x: 300 },
    center: {
        opacity: 1,
        x: 0,
        transition: { duration: 0.3, ease: 'easeOut' },
    },
    exit: {
        opacity: 0,
        x: -300,
        transition: { duration: 0.25, ease: 'easeIn' },
    },
};
