import { useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import Navbar from '../components/layout/Navbar.jsx';
import HomeworkForm from '../components/homework/HomeworkForm.jsx';
import Modal from '../components/common/Modal.jsx';
import Badge from '../components/common/Badge.jsx';
import Card from '../components/common/Card.jsx';
import useAuth from '../hooks/useAuth.js';
import useFetch from '../hooks/useFetch.js';
import { fadeUp } from '../utils/animations.js';

function inlineMarkdown(text) {
    return text.split(/(\*\*.*?\*\*|\*.*?\*)/g).map((part, index) => {
        if (part.startsWith('**')) return <strong key={index}>{part.slice(2, -2)}</strong>;
        if (part.startsWith('*')) return <em key={index}>{part.slice(1, -1)}</em>;
        return part;
    });
}

function MarkdownLite({ text = '' }) {
    const lines = text.split('\n').filter(Boolean);
    const list = lines.filter((line) => /^\d+\.\s/.test(line));
    if (list.length === lines.length && lines.length) {
        return <ol>{lines.map((line) => <li key={line}>{inlineMarkdown(line.replace(/^\d+\.\s/, ''))}</li>)}</ol>;
    }
    return lines.map((line) => <p key={line}>{inlineMarkdown(line)}</p>);
}

export default function Homework() {
    const { user, logout } = useAuth();
    const { data } = useFetch('/api/homework-help/history', {}, []);
    const [selected, setSelected] = useState(null);
    const history = data?.data ?? data ?? [];

    return (
        <motion.div className="app-shell" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <Navbar active="AI Tutor" user={{ name: user?.name ?? 'Student' }} onLogout={logout} />
            <main className="dashboard-content">
                <header className="page-header"><h1>Homework Help</h1><p>Ask the AI tutor and revisit past answers.</p></header>
                <section className="homework-page-grid">
                    <HomeworkForm />
                    <Card className="panel">
                        <h2>Homework History</h2>
                        <div className="history-list">
                            {(history.length ? history : [{ id: 1, subject: 'Math', question: 'Explain quadratic equations', answer: '**Quadratic equations** have degree two.', created_at: new Date().toISOString() }]).slice().reverse().map((item) => (
                                <button key={item.id} onClick={() => setSelected(item)}>
                                    <Badge type="points">{item.subject}</Badge>
                                    <strong>{item.question.slice(0, 70)}...</strong>
                                    <span>{new Date(item.created_at).toLocaleDateString()}</span>
                                </button>
                            ))}
                        </div>
                    </Card>
                </section>
                <Modal isOpen={Boolean(selected)} onClose={() => setSelected(null)} title={selected?.subject}>
                    <h3>{selected?.question}</h3>
                    <MarkdownLite text={selected?.answer ?? selected?.response} />
                </Modal>
            </main>
        </motion.div>
    );
}



