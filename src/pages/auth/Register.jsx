import { useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import { Link, useNavigate } from 'react-router-dom';
import { IconCheck } from '@tabler/icons-react';
import Button from '../../components/common/Button.jsx';
import Input from '../../components/common/Input.jsx';
import useForm from '../../hooks/useForm.js';
import useAuth from '../../hooks/useAuth.js';
import { authAPI } from '../../services/api.js';
import { fadeUp } from '../../utils/animations.js';

const levels = ['6Ã¨me', '5Ã¨me', '4Ã¨me', '3Ã¨me', 'Terminale', 'Licence', 'Master'];

export default function Register() {
    const [step, setStep] = useState(1);
    const navigate = useNavigate();
    const { refreshUser } = useAuth();
    const form = useForm({
        name: '', email: '', password: '', confirm_password: '',
        school: '', level: levels[0], city: '', parent_name: '', parent_phone: '', profile_photo: null,
    }, {
        name: (v) => (!v ? 'Name is required' : ''),
        email: (v) => (!v ? 'Email is required' : !/\S+@\S+\.\S+/.test(v) ? 'Use a valid email' : ''),
        password: (v) => (!v || v.length < 8 ? 'Password must be at least 8 characters' : ''),
        confirm_password: (v, values) => (v !== values.password ? 'Passwords must match' : ''),
        school: (v) => (step >= 2 && !v ? 'School is required' : ''),
        city: (v) => (step >= 2 && !v ? 'City is required' : ''),
    }, async (values) => {
        const data = new FormData();
        Object.entries(values).forEach(([key, value]) => value !== null && data.append(key, value));
        await authAPI.register(data);
        await refreshUser();
        navigate('/dashboard');
    });

    const next = () => setStep((current) => Math.min(current + 1, 3));
    const back = () => setStep((current) => Math.max(current - 1, 1));

    return (
        <motion.div className="register-page" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <section className="auth-card register-card">
                <span className="eyebrow">Create account</span>
                <h1>Join Dirasati</h1>
                <div className="stepper">
                    {[1, 2, 3].map((item) => (
                        <span className={item <= step ? 'active' : ''} key={item}>
                            {item < step ? <IconCheck size={16} /> : item}
                        </span>
                    ))}
                    <motion.i animate={{ width: `${((step - 1) / 2) * 100}%` }} />
                </div>
                <form onSubmit={form.handleSubmit}>
                    {step === 1 && (
                        <div className="form-grid">
                            <Input label="Name" name="name" value={form.values.name} error={form.errors.name} onChange={form.handleChange} onBlur={form.handleBlur} />
                            <Input label="Email" name="email" type="email" value={form.values.email} error={form.errors.email} onChange={form.handleChange} onBlur={form.handleBlur} />
                            <Input label="Password" name="password" type="password" value={form.values.password} error={form.errors.password} onChange={form.handleChange} onBlur={form.handleBlur} />
                            <Input label="Confirm password" name="confirm_password" type="password" value={form.values.confirm_password} error={form.errors.confirm_password} onChange={form.handleChange} onBlur={form.handleBlur} />
                        </div>
                    )}
                    {step === 2 && (
                        <div className="form-grid">
                            <Input label="School" name="school" value={form.values.school} error={form.errors.school} onChange={form.handleChange} onBlur={form.handleBlur} />
                            <label className="select-field"><span>Level</span><select name="level" value={form.values.level} onChange={form.handleChange}>{levels.map((level) => <option key={level}>{level}</option>)}</select></label>
                            <Input label="City" name="city" value={form.values.city} error={form.errors.city} onChange={form.handleChange} onBlur={form.handleBlur} />
                        </div>
                    )}
                    {step === 3 && (
                        <div className="form-grid">
                            <Input label="Parent name" name="parent_name" value={form.values.parent_name} onChange={form.handleChange} />
                            <Input label="Parent phone" name="parent_phone" value={form.values.parent_phone} onChange={form.handleChange} />
                            <label className="file-field"><span>Profile photo</span><input type="file" accept="image/*" onChange={(event) => form.handleChange({ target: { name: 'profile_photo', value: event.target.files[0] } })} /></label>
                        </div>
                    )}
                    <div className="form-actions">
                        {step > 1 && <Button variant="ghost" onClick={back}>Back</Button>}
                        {step < 3 ? <Button onClick={next}>Next</Button> : <Button type="submit" loading={form.isSubmitting}>Create account</Button>}
                    </div>
                </form>
                <p>Already registered? <Link to="/login">Sign in</Link></p>
            </section>
        </motion.div>
    );
}



