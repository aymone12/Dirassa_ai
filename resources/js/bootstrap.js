import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;

function isCancelledRequest(error) {
    return axios.isCancel?.(error)
        || error.code === 'ERR_CANCELED'
        || error.name === 'CanceledError'
        || error.message === 'canceled'
        || error.config?.signal?.aborted;
}

function friendlyApiError(error) {
    if (isCancelledRequest(error)) {
        return null;
    }

    if (!error.response) {
        if (navigator.onLine === false) {
            return {
                title: 'Hors connexion',
                message: 'Votre appareil semble hors ligne. Vérifiez votre connexion puis réessayez.',
                status: 0,
            };
        }

        return {
            title: 'Serveur indisponible',
            message: 'Le serveur ne répond pas pour le moment. Réessayez dans quelques instants.',
            status: 0,
        };
    }

    const status = error.response.status;
    const serverMessage = error.response.data?.message;

    if (status === 401) {
        return {
            title: 'Session expirée',
            message: 'Reconnectez-vous pour continuer à utiliser Dirassa AI.',
            status,
        };
    }

    if (status === 403) {
        return {
            title: 'Accès protégé',
            message: "Votre compte n'a pas accès à cette fonctionnalité.",
            status,
        };
    }

    if (status === 419) {
        return {
            title: 'Session sécurisée expirée',
            message: 'Actualisez la page puis réessayez.',
            status,
        };
    }

    if (status === 422) {
        return {
            title: 'Données à vérifier',
            message: serverMessage ?? 'Corrigez les champs demandés puis réessayez.',
            status,
        };
    }

    if (status === 429) {
        return {
            title: 'Limite du plan atteinte',
            message: serverMessage ?? 'Vous avez atteint la limite de votre plan. Passez à Pro pour continuer.',
            status,
        };
    }

    if (status >= 500) {
        return {
            title: 'Service momentanément indisponible',
            message: 'Nous avons enregistré le problème. Réessayez dans quelques instants.',
            status,
        };
    }

    return {
        title: 'Action impossible',
        message: serverMessage ?? 'Réessayez dans quelques instants.',
        status,
    };
}

window.axios.interceptors.response.use(
    (response) => response,
    (error) => {
        const detail = friendlyApiError(error);

        if (detail) {
            error.friendly = detail;
        }

        if (detail && !error.config?.silent) {
            window.dispatchEvent(new CustomEvent('dirassa:api-error', { detail }));
        }

        return Promise.reject(error);
    },
);
