export const fadeUp = {
    initial: { opacity: 0, y: 30 },
    animate: {
        opacity: 1,
        y: 0,
        transition: { duration: 0.6, ease: [0.22, 1, 0.36, 1] },
    },
    exit: { opacity: 0, y: -20, transition: { duration: 0.3 } },
};

export const staggerContainer = {
    animate: { transition: { staggerChildren: 0.1, delayChildren: 0.2 } },
};

export const cardHover = {
    whileHover: { y: -8, transition: { type: 'spring', stiffness: 400, damping: 25 } },
};

export const springButton = {
    whileTap: { scale: 0.95, transition: { type: 'spring', stiffness: 600, damping: 30 } },
};

export const scaleIn = {
    initial: { opacity: 0, scale: 0.9 },
    animate: {
        opacity: 1,
        scale: 1,
        transition: { duration: 0.4, ease: [0.22, 1, 0.36, 1] },
    },
};

