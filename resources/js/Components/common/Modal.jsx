// resources/js/Components/common/Modal.jsx - Shared animated dashboard modal.

import { AnimatePresence, motion } from 'framer-motion';
import { X } from 'lucide-react';
import { modalVariants } from '@/animations/variants';

export default function Modal({ open, title, children, footer, onClose, maxWidth = 'max-w-lg' }) {
    return (
        <AnimatePresence>
            {open && (
                <motion.div
                    className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#1E1B4B]/35 p-4 backdrop-blur-sm"
                    initial={{ opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={{ opacity: 0 }}
                >
                    <motion.div
                        variants={modalVariants}
                        initial="initial"
                        animate="animate"
                        exit="exit"
                        className={`my-4 max-h-[calc(100dvh-2rem)] w-full ${maxWidth} overflow-hidden rounded-2xl border border-[#E5E3FF] bg-white shadow-dashboard-md`}
                    >
                        <div className="flex items-center justify-between border-b border-[#E5E3FF] px-6 py-4">
                            <h2 className="text-lg font-bold text-[#1E1B4B]">{title}</h2>
                            <button
                                type="button"
                                onClick={onClose}
                                className="rounded-xl p-2 text-[#6B7280] transition hover:bg-[#F1F0FF] hover:text-[#1E1B4B]"
                            >
                                <X size={18} />
                            </button>
                        </div>
                        <div className="max-h-[calc(100dvh-10rem)] overflow-y-auto px-4 py-5 sm:px-6">{children}</div>
                        {footer && <div className="border-t border-[#E5E3FF] px-6 py-4">{footer}</div>}
                    </motion.div>
                </motion.div>
            )}
        </AnimatePresence>
    );
}
