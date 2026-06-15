import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useState,
} from 'react';
import { authAPI, studentAPI } from '../services/api.js';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [user, setUser] = useState(null);
    const [student, setStudent] = useState(null);
    const [isLoading, setIsLoading] = useState(true);

    const refreshUser = useCallback(async () => {
        setIsLoading(true);

        try {
            const response = await authAPI.getUser();
            setUser(response.data.user ?? response.data);
            setStudent(response.data.student ?? null);
            return response.data;
        } catch {
            setUser(null);
            setStudent(null);
            return null;
        } finally {
            setIsLoading(false);
        }
    }, []);

    useEffect(() => {
        refreshUser();
    }, [refreshUser]);

    const login = async (email, password) => {
        await authAPI.login(email, password);
        return refreshUser();
    };

    const register = async (data) => {
        await authAPI.register(data);
        return refreshUser();
    };

    const logout = async () => {
        await authAPI.logout();
        setUser(null);
        setStudent(null);
    };

    const updateProfile = async (data) => {
        const response = await studentAPI.updateProfile(data);
        setUser(response.data.user ?? response.data);
        setStudent(response.data.student ?? student);
        return response.data;
    };

    const value = useMemo(() => ({
        user,
        student,
        isAuthenticated: Boolean(user),
        isLoading,
        loading: isLoading,
        login,
        register,
        logout,
        setStudent,
        updateProfile,
        refreshUser,
    }), [user, student, isLoading, refreshUser]);

    return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
    const context = useContext(AuthContext);

    if (!context) {
        throw new Error('useAuth must be used within an AuthProvider.');
    }

    return context;
}

export default useAuth;


