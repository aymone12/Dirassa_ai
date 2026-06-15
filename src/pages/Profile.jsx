import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import Navbar from '../components/layout/Navbar.jsx';
import Button from '../components/common/Button.jsx';
import Card from '../components/common/Card.jsx';
import Input from '../components/common/Input.jsx';
import Badge from '../components/common/Badge.jsx';
import useAuth from '../hooks/useAuth.js';
import useForm from '../hooks/useForm.js';
import useFetch from '../hooks/useFetch.js';
import { fadeUp } from '../utils/animations.js';

const achievements = ['7-day streak', 'First exercise', 'Top 10', 'Bac ready'];

export default function Profile() {
    const { user, student, logout, updateProfile } = useAuth();
    const { data: points } = useFetch('/api/student/points', {}, []);
    const { data: results } = useFetch('/api/student/results', {}, []);
    const profile = useForm({
        name: user?.name ?? '', school: student?.school ?? '', level: student?.level ?? '', city: student?.city ?? '',
    }, { name: (value) => (!value ? 'Name is required' : '') }, updateProfile);
    const password = useForm({ current_password: '', password: '', password_confirmation: '' }, {
        password: (value) => (value.length < 8 ? 'Password must be at least 8 characters' : ''),
        password_confirmation: (value, values) => (value !== values.password ? 'Passwords must match' : ''),
    }, async () => {});

    return (
        <motion.div className="app-shell" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <Navbar active="Profile" user={{ name: user?.name ?? 'Student' }} onLogout={logout} />
            <main className="dashboard-content">
                <header className="profile-hero">
                    <div className="profile-avatar">{(user?.name ?? 'S').slice(0, 1)}</div>
                    <div><h1>{user?.name ?? 'Student'}</h1><p>{student?.school ?? 'Moroccan student'} Â· {student?.level ?? 'Level'}</p></div>
                </header>
                <section className="profile-grid">
                    <Card className="panel">
                        <h2>Edit profile</h2>
                        <form className="form-grid" onSubmit={profile.handleSubmit}>
                            <Input label="Name" name="name" value={profile.values.name} error={profile.errors.name} onChange={profile.handleChange} onBlur={profile.handleBlur} />
                            <Input label="School" name="school" value={profile.values.school} onChange={profile.handleChange} />
                            <Input label="Level" name="level" value={profile.values.level} onChange={profile.handleChange} />
                            <Input label="City" name="city" value={profile.values.city} onChange={profile.handleChange} />
                            <Button type="submit" loading={profile.isSubmitting}>Save profile</Button>
                        </form>
                    </Card>
                    <Card className="panel">
                        <h2>Change password</h2>
                        <form className="form-grid" onSubmit={password.handleSubmit}>
                            <Input label="Current password" name="current_password" type="password" value={password.values.current_password} onChange={password.handleChange} />
                            <Input label="New password" name="password" type="password" value={password.values.password} error={password.errors.password} onChange={password.handleChange} onBlur={password.handleBlur} />
                            <Input label="Confirm password" name="password_confirmation" type="password" value={password.values.password_confirmation} error={password.errors.password_confirmation} onChange={password.handleChange} onBlur={password.handleBlur} />
                            <Button type="submit" variant="teal" loading={password.isSubmitting}>Update password</Button>
                        </form>
                    </Card>
                </section>
                <section className="dashboard-grid">
                    <Card className="panel"><h2>Achievements</h2><div className="achievement-list">{achievements.map((item) => <Badge type="rank" key={item}>{item}</Badge>)}</div></Card>
                    <Card className="panel" glow><h2>Stats Summary</h2><p>Total points: {points?.total ?? 2450}</p><p>Total exercises: {results?.total ?? 84}</p><p>Study hours estimated: {Math.round((results?.total ?? 84) * 0.25)}</p></Card>
                </section>
            </main>
        </motion.div>
    );
}



