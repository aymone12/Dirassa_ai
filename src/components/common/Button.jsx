import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import LoadingSpinner from './LoadingSpinner.jsx';
import { springButton } from '../../utils/animations.js';

const variants = {
    primary: 'ui-button--primary',
    ghost: 'ui-button--ghost',
    danger: 'ui-button--danger',
    teal: 'ui-button--teal',
};

const sizes = {
    sm: 'ui-button--sm',
    md: 'ui-button--md',
    lg: 'ui-button--lg',
};

export default function Button({
    variant = 'primary',
    size = 'md',
    loading = false,
    disabled = false,
    leftIcon,
    rightIcon,
    onClick,
    children,
    className = '',
    type = 'button',
    ...rest
}) {
    const isDisabled = disabled || loading;

    return (
        <motion.button
            type={type}
            className={[
                'ui-button',
                variants[variant] ?? variants.primary,
                sizes[size] ?? sizes.md,
                className,
            ].filter(Boolean).join(' ')}
            disabled={isDisabled}
            onClick={onClick}
            {...(!isDisabled ? springButton : {})}
            {...rest}
        >
            {loading ? <LoadingSpinner size={size === 'lg' ? 'md' : 'sm'} /> : leftIcon}
            <span>{children}</span>
            {!loading && rightIcon}
        </motion.button>
    );
}


