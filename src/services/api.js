import axios from 'axios';
import toast from 'react-hot-toast';

function getCookie(name) {
    if (typeof document === 'undefined') {
        return null;
    }

    const cookie = document.cookie
        .split('; ')
        .find((row) => row.startsWith(`${name}=`));

    return cookie ? decodeURIComponent(cookie.split('=')[1]) : null;
}

function showToastError(message) {
    if (typeof window === 'undefined') {
        return;
    }

    toast.error(message);
    window.dispatchEvent(new CustomEvent('toast:error', { detail: { message } }));
}

export const api = axios.create({
    baseURL: import.meta.env.VITE_API_URL || '',
    withCredentials: true,
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

api.interceptors.request.use((config) => {
    const token = getCookie('XSRF-TOKEN');

    if (token) {
        config.headers['X-XSRF-TOKEN'] = token;
    }

    if (config.data instanceof FormData) {
        delete config.headers['Content-Type'];
    }

    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        const status = error.response?.status;

        if (status === 401 && !error.config?.skipAuthRedirect && typeof window !== 'undefined' && window.location.pathname !== '/login') {
            window.location.assign('/login');
        }

        if (status === 422) {
            return Promise.reject(error.response.data);
        }

        if (status >= 500) {
            showToastError('Something went wrong. Please try again.');
        }

        return Promise.reject(error);
    },
);

export const authAPI = {
    csrf: () => api.get('/sanctum/csrf-cookie'),
    login: async (email, password) => {
        await authAPI.csrf();
        return api.post('/api/login', { email, password });
    },
    register: async (data) => {
        await authAPI.csrf();
        return api.post('/api/register', data);
    },
    logout: async () => {
        await authAPI.csrf();
        return api.post('/api/logout');
    },
    getUser: () => api.get('/api/user', { skipAuthRedirect: true }),
};

export const coursesAPI = {
    getAll: (subject, level, page = 1) => api.get('/api/courses', { params: { subject, level, page } }),
    getById: (id) => api.get(`/api/courses/${id}`),
};

export const exercisesAPI = {
    getByCourse: (courseId) => api.get(`/api/courses/${courseId}/exercises`),
    submit: (exerciseId, answer) => api.post(`/api/exercises/${exerciseId}/submit`, { answer }),
};

export const homeworkAPI = {
    ask: (question, subject) => api.post('/api/homework-help', { question, subject }),
    getHistory: () => api.get('/api/homework-help/history'),
};

export const studyPlanAPI = {
    generate: (date, preferences = {}) => api.post('/api/generate-study-plan', { date, ...preferences }),
    getByDate: (date) => api.get('/api/study-plan', { params: { date } }),
};

export const leaderboardAPI = {
    get: (page = 1, params = {}) => api.get('/api/leaderboard', { params: { page, ...params } }),
};

export const studentAPI = {
    getResults: () => api.get('/api/student/results'),
    getPoints: () => api.get('/api/student/points'),
    updateProfile: (data) => api.put('/api/student/profile', data),
};

export default api;


