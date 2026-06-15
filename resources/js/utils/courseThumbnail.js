export const COURSE_FALLBACK_THUMBNAIL = '/images/courses/course-fallback.svg';

export function isUsableCourseThumbnail(url) {
    if (!url) return false;

    // Seed data references local files that are not present in public/images/courses.
    // Avoid requesting them so students do not see broken images or console 404s.
    return url === COURSE_FALLBACK_THUMBNAIL || !url.startsWith('/images/courses/');
}

export function safeThumbnailUrl(url) {
    if (!isUsableCourseThumbnail(url)) {
        return COURSE_FALLBACK_THUMBNAIL;
    }

    return url.replace('/default.jpg', '/hqdefault.jpg');
}
