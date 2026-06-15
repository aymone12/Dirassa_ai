export default function Card({
    glass = true,
    glow = false,
    children,
    className = '',
    ...rest
}) {
    return (
        <div
            className={[
                'ui-card',
                glass ? 'ui-card--glass' : 'ui-card--solid',
                glow ? 'ui-card--glow' : '',
                className,
            ].filter(Boolean).join(' ')}
            {...rest}
        >
            {children}
        </div>
    );
}


