// resources/js/Components/ExamSimulator/AttemptHistoryChart.jsx - Attempt score progression chart.

import { Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

export default function AttemptHistoryChart({ history = [] }) {
    const data = history.map((attempt) => ({
        label: `#${attempt.attempt_number}`,
        score: Number(attempt.score_out_of_20) || 0,
    }));

    return (
        <div className="h-64 rounded-2xl border border-[#E5E3FF] bg-white p-4">
            <ResponsiveContainer width="100%" height="100%">
                <LineChart data={data}>
                    <XAxis dataKey="label" stroke="#6B7280" />
                    <YAxis domain={[0, 20]} stroke="#6B7280" />
                    <Tooltip formatter={(value) => [`${value} / 20`, 'Score']} />
                    <Line type="monotone" dataKey="score" stroke="#5B6CF9" strokeWidth={3} dot={{ r: 5 }} />
                </LineChart>
            </ResponsiveContainer>
        </div>
    );
}
