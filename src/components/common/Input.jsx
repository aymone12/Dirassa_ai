import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';

export default function Input({
    label,
    error,
    icon,
    type = 'text',
    className = '',
    id,
    ...rest
}) {
    const inputId = id || rest.name || label?.toLowerCase().replace(/\s+/g, '-');

    return (
        <label className={`ui-input ${className}`} htmlFor={inputId}>
            {label && <span className="ui-input__label">{label}</span>}
            <span className={`ui-input__field ${error ? 'ui-input__field--error' : ''}`}>
                {icon && <span className="ui-input__icon">{icon}</span>}
                <input id={inputId} type={type} {...rest} />
            </span>
            <AnimatePresence>
                {error && (
                    <motion.span
                        className="ui-input__error"
                        initial={{ opacity: 0, y: -6 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: -6 }}
                        transition={{ duration: 0.2 }}
                    >
                        {error}
                    </motion.span>
                )}
            </AnimatePresence>
        </label>
    );
}


