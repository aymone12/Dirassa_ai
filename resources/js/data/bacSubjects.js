export const BAC_TRACKS = {
    regional: {
        label: 'Régional Exam (1ère Bac)',
        year: 1,
        subjects: [
            { name: 'اللغة العربية', en: 'Arabic Language & Literature', coeff: null, icon: '📚' },
            { name: 'التربية الإسلامية', en: 'Islamic Education', coeff: null, icon: '🕌' },
            { name: 'الفرنسية', en: 'French', coeff: null, icon: '🇫🇷' },
            { name: 'التاريخ والجغرافيا', en: 'History-Geography', coeff: null, icon: '🌍' },
        ],
    },
    sciences_physiques: {
        label: 'Sciences Physiques',
        year: 2,
        subjects: [
            { name: 'الفيزياء والكيمياء', en: 'Physics & Chemistry', coeff: 7, icon: '⚗️' },
            { name: 'الرياضيات', en: 'Mathematics', coeff: 7, icon: '📐' },
            { name: 'علوم الحياة والأرض', en: 'Life & Earth Sciences', coeff: 5, icon: '🧬' },
            { name: 'الفلسفة', en: 'Philosophy', coeff: 2, icon: '🧠' },
            { name: 'الإنجليزية', en: 'English', coeff: 2, icon: '🇬🇧' },
        ],
    },
    svt: {
        label: 'SVT',
        year: 2,
        subjects: [
            { name: 'علوم الحياة والأرض', en: 'Life & Earth Sciences', coeff: 7, icon: '🧬' },
            { name: 'الفيزياء والكيمياء', en: 'Physics & Chemistry', coeff: 5, icon: '⚗️' },
            { name: 'الرياضيات', en: 'Mathematics', coeff: 4, icon: '📐' },
            { name: 'الفلسفة', en: 'Philosophy', coeff: 2, icon: '🧠' },
            { name: 'الإنجليزية', en: 'English', coeff: 2, icon: '🇬🇧' },
        ],
    },
    sciences_economiques: {
        label: 'Sciences Économiques',
        year: 2,
        subjects: [
            { name: 'الاقتصاد والتدبير', en: 'Economics & Management', coeff: 6, icon: '📊' },
            { name: 'الرياضيات', en: 'Mathematics', coeff: 4, icon: '📐' },
            { name: 'التاريخ والجغرافيا', en: 'History-Geography', coeff: 3, icon: '🌍' },
            { name: 'الفلسفة', en: 'Philosophy', coeff: 2, icon: '🧠' },
            { name: 'الإنجليزية', en: 'English', coeff: 2, icon: '🇬🇧' },
        ],
    },
    lettres: {
        label: 'Lettres & Sciences Humaines',
        year: 2,
        subjects: [
            { name: 'الأدب العربي', en: 'Arabic Literature', coeff: 5, icon: '📚' },
            { name: 'التاريخ والجغرافيا', en: 'History-Geography', coeff: 4, icon: '🌍' },
            { name: 'الفلسفة', en: 'Philosophy', coeff: 3, icon: '🧠' },
            { name: 'الفرنسية', en: 'French', coeff: 2, icon: '🇫🇷' },
            { name: 'الإنجليزية', en: 'English', coeff: 2, icon: '🇬🇧' },
        ],
    },
};

export const SECOND_YEAR_TRACKS = ['sciences_physiques', 'svt', 'sciences_economiques', 'lettres'];

export function subjectsForProfile(year, track) {
    if (Number(year) === 1) {
        const trackSubjects = BAC_TRACKS[track || 'sciences_physiques']?.subjects ?? BAC_TRACKS.sciences_physiques.subjects;
        const regionalSubjects = BAC_TRACKS.regional.subjects;
        const existing = new Set(regionalSubjects.map((subject) => subject.en));

        return [
            ...regionalSubjects,
            ...trackSubjects.filter((subject) => !existing.has(subject.en)),
        ];
    }

    const key = track || 'sciences_physiques';

    return BAC_TRACKS[key]?.subjects ?? BAC_TRACKS.sciences_physiques.subjects;
}

export function trackLabel(track) {
    return BAC_TRACKS[track]?.label ?? BAC_TRACKS.sciences_physiques.label;
}
