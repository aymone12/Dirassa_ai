import { useState } from 'react';
import Modal from '../common/Modal.jsx';

const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const periods = ['morning', 'afternoon', 'evening'];

const defaultSessions = [
    { day: 'Mon', period: 'morning', subject: 'Math', title: 'Algebra drills', duration: '45 min' },
    { day: 'Tue', period: 'afternoon', subject: 'SVT', title: 'Cell biology recap', duration: '35 min' },
    { day: 'Wed', period: 'evening', subject: 'PC', title: 'Electricity practice', duration: '50 min' },
    { day: 'Fri', period: 'morning', subject: 'French', title: 'Essay structure', duration: '30 min' },
    { day: 'Sat', period: 'afternoon', subject: 'Math', title: 'Mock exam', duration: '60 min' },
];

function sessionsFor(sessions, day, period) {
    return sessions.filter((session) => session.day === day && session.period === period);
}

export default function StudyPlanCalendar({ sessions = defaultSessions }) {
    const [selectedSession, setSelectedSession] = useState(null);

    return (
        <div className="study-calendar">
            <div className="study-calendar__grid">
                {days.map((day) => (
                    <section className="study-day" key={day}>
                        <h3>{day}</h3>
                        {periods.map((period) => (
                            <div className="study-period" key={period}>
                                <span>{period}</span>
                                {sessionsFor(sessions, day, period).map((session) => (
                                    <button
                                        className={`session-chip session-chip--${session.subject.toLowerCase().replace(/\s+/g, '-')}`}
                                        type="button"
                                        key={`${session.day}-${session.period}-${session.title}`}
                                        onClick={() => setSelectedSession(session)}
                                    >
                                        {session.subject}
                                    </button>
                                ))}
                            </div>
                        ))}
                    </section>
                ))}
            </div>

            <Modal
                isOpen={Boolean(selectedSession)}
                onClose={() => setSelectedSession(null)}
                title={selectedSession?.title}
            >
                {selectedSession && (
                    <div className="session-details">
                        <p><strong>Subject:</strong> {selectedSession.subject}</p>
                        <p><strong>Time:</strong> {selectedSession.day}, {selectedSession.period}</p>
                        <p><strong>Duration:</strong> {selectedSession.duration}</p>
                        {selectedSession.notes && <p>{selectedSession.notes}</p>}
                    </div>
                )}
            </Modal>
        </div>
    );
}


