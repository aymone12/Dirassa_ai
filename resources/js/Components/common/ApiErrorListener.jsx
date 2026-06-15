import { AnimatePresence, motion } from 'framer-motion';
import { useEffect, useState } from 'react';
import Toast from './Toast';

export default function ApiErrorListener() {
    const [error, setError] = useState(null);

    useEffect(() => {
        const handleError = (event) => {
            setError((current) => {
                const incoming = event.detail;

                if (current?.title === incoming?.title && current?.message === incoming?.message) {
                    return current;
                }

                return incoming;
            });
        };

        window.addEventListener('dirassa:api-error', handleError);

        return () => window.removeEventListener('dirassa:api-error', handleError);
    }, []);

    useEffect(() => {
        if (!error) return undefined;

        const timeout = window.setTimeout(() => setError(null), 5500);

        return () => window.clearTimeout(timeout);
    }, [error]);

    return (
        <AnimatePresence>
            {error && (
                <motion.div
                    initial={{ opacity: 0, y: 16 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: 16 }}
                    className="fixed bottom-24 right-4 z-[70] w-[min(24rem,calc(100vw-2rem))] lg:bottom-6"
                >
                    <Toast type="warning" title={error.title} message={error.message} />
                </motion.div>
            )}
        </AnimatePresence>
    );
}
