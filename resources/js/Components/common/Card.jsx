// resources/js/Components/common/Card.jsx - Shared white dashboard card shell.

import { motion } from 'framer-motion';
import { cardVariants } from '@/animations/variants';

export default function Card({ children, className = '', animated = true, ...props }) {
    const Component = animated ? motion.div : 'div';
    const animationProps = animated
        ? {
            variants: cardVariants,
            initial: 'initial',
            animate: 'animate',
        }
        : {};

    return (
        <Component
            className={`min-w-0 rounded-2xl border border-[#E5E3FF] bg-white app-card-padding shadow-dashboard-sm ${className}`}
            {...animationProps}
            {...props}
        >
            {children}
        </Component>
    );
}
