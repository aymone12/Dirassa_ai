import { IconCrown, IconStarFilled } from '@tabler/icons-react';

const difficultyClasses = {
    easy: 'ui-badge--easy',
    medium: 'ui-badge--medium',
    hard: 'ui-badge--hard',
};

export default function Badge({
    type = 'difficulty',
    difficulty = 'easy',
    children,
    className = '',
}) {
    const isRank = type === 'rank';
    const isPoints = type === 'points';
    const badgeClass = isRank
        ? 'ui-badge--rank'
        : isPoints
            ? 'ui-badge--points'
            : difficultyClasses[difficulty] ?? difficultyClasses.easy;

    return (
        <span className={['ui-badge', badgeClass, className].filter(Boolean).join(' ')}>
            {isRank && <IconCrown size={15} />}
            {isPoints && <IconStarFilled size={14} />}
            {children ?? (isRank ? 'Rank' : isPoints ? 'Points' : difficulty)}
        </span>
    );
}


