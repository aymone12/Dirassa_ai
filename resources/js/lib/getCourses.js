import { courses, users } from '@/data/courses';

const PLACEHOLDER_PREFIXES = ['VIDEO_ID_', 'PLAYLIST_ID_'];

export function getCoursesForUser(email) {
    const level = users[email];

    return courses[level] || [];
}

export function hasFixedVideo(course) {
    return Boolean(course.videoId) && !PLACEHOLDER_PREFIXES.some((prefix) => course.videoId.startsWith(prefix));
}

export function coursesMissingFixedVideo(email) {
    return getCoursesForUser(email).filter((course) => !hasFixedVideo(course));
}

export function subjectForYoutubeApi(subject) {
    return {
        'Arabic Language & Literature': 'Langue Arabe',
        'Islamic Education': 'Éducation Islamique',
        'French (2nd Foreign Language)': 'Français',
        'History and Geography': 'Histoire-Géographie',
        'Physics & Chemistry': 'Physique-Chimie',
        'Mathematics': 'Mathématiques',
        'Life & Earth Sciences': 'SVT',
        'Philosophy': 'Philosophie',
        'English': 'Anglais',
    }[subject] || subject;
}

export function lessonIdForCourse(email, course) {
    const level = users[email] || 'bac';
    const slug = course.subject
        .toLowerCase()
        .replace(/&/g, 'and')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '')
        .slice(0, 10);

    return `${level}-${slug}`.slice(0, 20);
}

export function iframeHtmlForVideo(course, embedUrl) {
    const title = course.coefficient
        ? `${course.subject} - Coefficient ${course.coefficient}`
        : course.subject;

    return `<iframe width="560" height="315"
      src="${embedUrl}"
      title="${title}" frameborder="0"
      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
      referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>`;
}

export function renderCourses(email) {
    const list = getCoursesForUser(email);
    const seenVideoIds = new Set();

    return list.filter(hasFixedVideo).filter((course) => {
        if (seenVideoIds.has(course.videoId)) {
            return false;
        }

        seenVideoIds.add(course.videoId);
        return true;
    }).map((course) => {
        const title = course.coefficient
            ? `${course.subject} - Coefficient ${course.coefficient}`
            : course.subject;

        if (course.type === 'playlist') {
            return `<iframe width="560" height="315"
        src="https://www.youtube-nocookie.com/embed/videoseries?list=${course.videoId}"
        title="${title}" frameborder="0" allowfullscreen></iframe>`;
        }

        return `<iframe width="560" height="315"
      src="https://www.youtube-nocookie.com/embed/${course.videoId}?rel=0&modestbranding=1&enablejsapi=1"
      title="${title}" frameborder="0"
      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
      referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>`;
    }).join('\n');
}
