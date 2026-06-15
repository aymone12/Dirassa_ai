export default function LoadingSpinner({ size = 'md' }) {
    return (
        <span
            className={`loading-spinner loading-spinner--${size}`}
            aria-label="Loading"
            role="status"
        />
    );
}


