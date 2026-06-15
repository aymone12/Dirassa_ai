import { useCallback, useEffect, useMemo, useState } from 'react';
import { leaderboardAPI } from '../services/api.js';

export default function useLeaderboard(currentUserId, filters = {}) {
    const [rankings, setRankings] = useState([]);
    const [page, setPage] = useState(1);
    const [hasMore, setHasMore] = useState(true);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const fetchPage = useCallback(async (nextPage = 1, append = false) => {
        if (loading) {
            return;
        }

        setLoading(true);
        setError(null);

        try {
            const response = await leaderboardAPI.get(nextPage, filters);
            const payload = response.data;
            const items = payload.data ?? payload.rankings ?? payload;
            const nextItems = items.map((item) => ({
                ...item,
                isCurrentUser: item.id === currentUserId || item.user_id === currentUserId,
            }));

            setRankings((current) => (append ? [...current, ...nextItems] : nextItems));
            setPage(nextPage);
            setHasMore(Boolean(
                payload.next_page_url
                ?? payload.has_more
                ?? (payload.current_page && payload.last_page && payload.current_page < payload.last_page)
            ));
        } catch (requestError) {
            setError(requestError);
        } finally {
            setLoading(false);
        }
    }, [currentUserId, JSON.stringify(filters), loading]);

    useEffect(() => {
        fetchPage(1, false);
    }, [JSON.stringify(filters)]);

    const loadMore = useCallback(() => {
        if (!hasMore || loading) {
            return;
        }

        fetchPage(page + 1, true);
    }, [fetchPage, hasMore, loading, page]);

    const currentUserRank = useMemo(() => (
        rankings.find((rank) => rank.id === currentUserId || rank.user_id === currentUserId) ?? null
    ), [rankings, currentUserId]);

    return {
        rankings,
        currentUserRank,
        loading,
        error,
        hasMore,
        loadMore,
    };
}


