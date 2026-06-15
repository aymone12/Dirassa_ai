import { useEffect, useState } from 'react';
import Button from '../common/Button.jsx';
import Card from '../common/Card.jsx';

const subjects = ['Math', 'SVT', 'Physique Chimie', 'French', 'Arabic', 'English'];

export default function HomeworkForm() {
    const [subject, setSubject] = useState(subjects[0]);
    const [question, setQuestion] = useState('');
    const [loading, setLoading] = useState(false);
    const [response, setResponse] = useState('');
    const [typedResponse, setTypedResponse] = useState('');

    useEffect(() => {
        if (!response) {
            setTypedResponse('');
            return undefined;
        }

        let index = 0;
        const timer = window.setInterval(() => {
            index += 1;
            setTypedResponse(response.slice(0, index));

            if (index >= response.length) {
                window.clearInterval(timer);
            }
        }, 18);

        return () => window.clearInterval(timer);
    }, [response]);

    const submitQuestion = async (event) => {
        event.preventDefault();
        setLoading(true);
        setResponse('');

        try {
            const result = await fetch('/api/homework-help', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ subject, question }),
            });
            const data = await result.json();
            setResponse(data.answer || data.message || 'I received your question and will guide you step by step.');
        } catch {
            setResponse('Unable to reach the AI tutor right now. Please try again in a moment.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <Card className="homework-form" glow>
            <form onSubmit={submitQuestion}>
                <label>
                    <span>Subject</span>
                    <select value={subject} onChange={(event) => setSubject(event.target.value)}>
                        {subjects.map((item) => (
                            <option key={item} value={item}>{item}</option>
                        ))}
                    </select>
                </label>

                <label>
                    <span>Your question</span>
                    <textarea
                        value={question}
                        placeholder="Paste your homework question here..."
                        onChange={(event) => setQuestion(event.target.value)}
                    />
                </label>

                <Button type="submit" loading={loading} disabled={!question.trim()}>
                    Ask AI tutor
                </Button>
            </form>

            {typedResponse && (
                <div className="homework-response">
                    <strong>AI response</strong>
                    <p>{typedResponse}<span className="typing-cursor" /></p>
                </div>
            )}
        </Card>
    );
}


