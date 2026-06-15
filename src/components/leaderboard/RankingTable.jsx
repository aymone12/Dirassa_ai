import { useRef } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import { IconCrown } from '@tabler/icons-react';
import Card from '../common/Card.jsx';
import { fadeUp, scaleIn, staggerContainer } from '../../utils/animations.js';

const podiumClasses = ['gold', 'silver', 'bronze'];

function initials(name = '') {
    return name.split(' ').map((part) => part[0]).join('').slice(0, 2).toUpperCase();
}

export default function RankingTable({ users = [], currentUserId }) {
    const podiumRef = useRef(null);
    const rowsRef = useRef(null);
    const podiumInView = useInView(podiumRef, { once: true, margin: '-80px' });
    const rowsInView = useInView(rowsRef, { once: true, margin: '-80px' });
    const topThree = users.slice(0, 3);
    const rest = users.slice(3);

    return (
        <Card className="ranking-table" glow>
            <motion.div
                ref={podiumRef}
                className="ranking-podium"
                initial="initial"
                animate={podiumInView ? 'animate' : 'initial'}
                variants={staggerContainer}
            >
                {topThree.map((user, index) => (
                    <motion.div
                        className={`ranking-podium__item ${podiumClasses[index]}`}
                        key={user.id}
                        variants={scaleIn}
                    >
                        <IconCrown size={28} />
                        <span>{index + 1}</span>
                        <strong>{user.name}</strong>
                        <small>{user.points.toLocaleString()} pts</small>
                    </motion.div>
                ))}
            </motion.div>

            <motion.div
                ref={rowsRef}
                className="ranking-rows"
                role="table"
                aria-label="Leaderboard rankings"
                initial="initial"
                animate={rowsInView ? 'animate' : 'initial'}
                variants={staggerContainer}
            >
                {rest.map((user, index) => (
                    <motion.div
                        className={`ranking-row ${user.id === currentUserId ? 'current' : ''}`}
                        role="row"
                        key={user.id}
                        variants={fadeUp}
                    >
                        <span>#{index + 4}</span>
                        <b>{initials(user.name)}</b>
                        <strong>{user.name}</strong>
                        <small>{user.city}</small>
                        <em>{user.points.toLocaleString()} pts</em>
                    </motion.div>
                ))}
            </motion.div>
        </Card>
    );
}


