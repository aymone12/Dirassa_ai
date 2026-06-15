import { useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import { Link, useNavigate } from 'react-router-dom';
import { IconMail, IconLock } from '@tabler/icons-react';
import Button from '../../components/common/Button.jsx';
import Input from '../../components/common/Input.jsx';
import useForm from '../../hooks/useForm.js';
import useAuth from '../../hooks/useAuth.js';
import { authAPI } from '../../services/api.js';
import { fadeUp } from '../../utils/animations.js';

const validators = {
    email: (value) => (!value ? 'Email is required' : !/\S+@\S+\.\S+/.test(value) ? 'Use a valid email' : ''),
    password: (value) => (!value || value.length < 8 ? 'Password must be at least 8 characters' : ''),
};

export default function Login() {
    const navigate = useNavigate();
    const { refreshUser } = useAuth();
    const [failed, setFailed] = useState(false);
    const [serverError, setServerError] = useState('');
    const form = useForm({ email: '', password: '', remember: false }, validators, async (values) => {
        try {
            setServerError('');
            await authAPI.login(values.email, values.password);
            await refreshUser();
            navigate('/dashboard');
        } catch {
            setFailed(true);
            setServerError('Invalid email or password.');
            window.setTimeout(() => setFailed(false), 450);
        }
    });

    return (
        <motion.div className="auth-page" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <motion.section className={`auth-card ${failed ? 'auth-card--shake' : ''}`}>
                <span className="eyebrow">Welcome back</span>
                <h1>Sign in to Dirasati</h1>
                <form onSubmit={form.handleSubmit}>
                    <Input label="Email" name="email" type="email" icon={<IconMail size={18} />} value={form.values.email} error={form.errors.email} onChange={form.handleChange} onBlur={form.handleBlur} />
                    <Input label="Password" name="password" type="password" icon={<IconLock size={18} />} value={form.values.password} error={form.errors.password} onChange={form.handleChange} onBlur={form.handleBlur} />
                    <div className="auth-row">
                        <label><input name="remember" type="checkbox" checked={form.values.remember} onChange={form.handleChange} /> Remember me</label>
                        <a href="#forgot">Forgot password?</a>
                    </div>
                    {serverError && <p className="auth-error">{serverError}</p>}
                    <Button type="submit" loading={form.isSubmitting} size="lg">Sign In</Button>
                </form>
                <p>New here? <Link to="/register">Create an account</Link></p>
            </motion.section>

            <section className="auth-visual">
                <div className="auth-gradient" />
                {['2450 points', '#12 weekly rank', '7 day streak'].map((stat, index) => (
                    <motion.div className="floating-stat" key={stat} animate={{ y: [0, -14, 0] }} transition={{ duration: 3, repeat: Infinity, delay: index * 0.35 }}>
                        {stat}
                    </motion.div>
                ))}
            </section>
        </motion.div>
    );
}



