import { useCallback, useEffect, useState } from 'react';
import api from '../services/api.js';

export default function useFetch(url, options = {}, dependencies = []) {
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(Boolean(url));
    const [error, setError] = useState(null);

    const fetchData = useCallback(async (signal) => {
        if (!url) {
            setLoading(false);
            return null;
        }

        setLoading(true);
        setError(null);

        try {
            const response = await api.request({ url, signal, ...options });
            setData(response.data);
            return response.data;
        } catch (requestError) {
            if (requestError.name !== 'CanceledError' && requestError.code !== 'ERR_CANCELED') {
                setError(requestError);
            }
            return null;
        } finally {
            setLoading(false);
        }
    }, [url, JSON.stringify(options)]);

    useEffect(() => {
        const controller = new AbortController();
        fetchData(controller.signal);
        return () => controller.abort();
    }, [fetchData, ...dependencies]);

    const refetch = useCallback(() => fetchData(), [fetchData]);

    return { data, loading, error, refetch };
}


