import { useEffect } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import { IconX } from '@tabler/icons-react';

export default function Modal({ isOpen, onClose, title, children }) {
    useEffect(() => {
        if (!isOpen) {
            return undefined;
        }

        const handleKeyDown = (event) => {
            if (event.key === 'Escape') {
                onClose?.();
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [isOpen, onClose]);

    return (
        <AnimatePresence>
            {isOpen && (
                <motion.div
                    className="ui-modal"
                    initial={{ opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={{ opacity: 0 }}
                    onMouseDown={onClose}
                >
                    <motion.div
                        className="ui-modal__panel"
                        initial={{ opacity: 0, y: 40, scale: 0.98 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={{ opacity: 0, y: 40, scale: 0.98 }}
                        transition={{ duration: 0.28, ease: [0.34, 1.56, 0.64, 1] }}
                        onMouseDown={(event) => event.stopPropagation()}
                    >
                        <div className="ui-modal__header">
                            {title && <h2>{title}</h2>}
                            <button type="button" aria-label="Close modal" onClick={onClose}>
                                <IconX size={20} />
                            </button>
                        </div>
                        <div className="ui-modal__body">{children}</div>
                    </motion.div>
                </motion.div>
            )}
        </AnimatePresence>
    );
}


