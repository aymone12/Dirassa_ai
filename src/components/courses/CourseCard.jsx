import { useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import { IconClock, IconPlayerPlay } from '@tabler/icons-react';
import Badge from '../common/Badge.jsx';
import { cardHover } from '../../utils/animations.js';

function getYoutubeThumbnail(link) {
    const match = link?.match(/(?:youtu\.be\/|v=|embed\/)([a-zA-Z0-9_-]{6,})/);
    return match ? `https://img.youtube.com/vi/${match[1]}/hqdefault.jpg` : null;
}

export default function CourseCard({ course }) {
    const [isHovered, setIsHovered] = useState(false);
    const thumbnail = course.thumbnail_url || getYoutubeThumbnail(course.youtube_link);

    return (
        <motion.article
            className="course-card"
            onMouseEnter={() => setIsHovered(true)}
            onMouseLeave={() => setIsHovered(false)}
            {...cardHover}
        >
            <div className="course-card__media">
                {thumbnail ? <img src={thumbnail} alt="" /> : <div className="course-card__placeholder" />}
                <AnimatePresence>
                    {isHovered && (
                        <motion.a
                            className="course-card__watch"
                            href={`/courses/${course.id}`}
                            initial={{ opacity: 0, y: 12 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={{ opacity: 0, y: 12 }}
                        >
                            <IconPlayerPlay size={18} />
                            Watch Now
                        </motion.a>
                    )}
                </AnimatePresence>
            </div>

            <div className="course-card__body">
                <div className="course-card__badges">
                    <Badge type="points">{course.subject}</Badge>
                    <Badge difficulty="easy">{course.level}</Badge>
                </div>
                <h3>{course.title}</h3>
                <span className="course-card__duration">
                    <IconClock size={17} />
                    {course.duration_minutes} min
                </span>
            </div>
        </motion.article>
    );
}


