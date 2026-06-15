export const TIMETABLE = {
    lundi: [
        { slot: '8h00-10h00', subject: 'SVT', label: 'Sciences de la Vie', color: 'teal', type: 'lesson' },
        { slot: '10h15-12h15', subject: 'Physique-Chimie', label: 'Physique-Chimie', color: 'orange', type: 'lesson' },
        { slot: '14h00-15h00', subject: 'Langue Arabe', label: 'Langue Arabe', color: 'pink', type: 'lesson' },
        { slot: '15h00-16h00', subject: 'Histoire-Géo', label: 'Hist-Géo / Éd. Islam.', color: 'red', type: 'school_exam' },
    ],
    mardi: [
        { slot: '8h00-10h00', subject: 'Mathématiques', label: 'Mathématiques', color: 'blue', type: 'lesson' },
        { slot: '10h15-12h15', subject: 'Français', label: 'Langue Française', color: 'amber', type: 'lesson' },
        { slot: '14h00-16h00', subject: 'SVT', label: 'TP SVT (Labo)', color: 'teal', type: 'exam_prep' },
    ],
    mercredi: [
        { slot: '8h00-10h00', subject: 'Physique-Chimie', label: 'Physique-Chimie', color: 'orange', type: 'lesson' },
        { slot: '10h15-12h15', subject: 'Mathématiques', label: 'Mathématiques', color: 'blue', type: 'lesson' },
        { slot: '14h00-15h00', subject: 'Philosophie', label: 'Philosophie', color: 'violet', type: 'lesson' },
        { slot: '15h00-16h00', subject: 'Éducation Physique', label: 'Éducation Physique', color: 'green', type: 'school_exam' },
    ],
    jeudi: [
        { slot: '8h00-10h00', subject: 'Langue Arabe', label: 'Langue Arabe', color: 'pink', type: 'lesson' },
        { slot: '10h15-11h15', subject: 'Physique-Chimie', label: 'Physique-Chimie', color: 'orange', type: 'exam_prep' },
        { slot: '11h15-12h15', subject: 'Philosophie', label: 'Philosophie', color: 'violet', type: 'lesson' },
        { slot: '15h00-16h00', subject: 'Mathématiques', label: 'Mathématiques', color: 'blue', type: 'lesson' },
    ],
    vendredi: [
        { slot: '8h00-10h00', subject: 'SVT', label: 'Sciences de la Terre', color: 'teal', type: 'national_exam' },
        { slot: '10h15-12h15', subject: 'Anglais', label: 'Langue Anglaise', color: 'amber', type: 'lesson' },
    ],
};

export const DAYS_FR = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi'];

export const SUBJECT_COLORS = {
    teal: { bg: '#E1F5EE', text: '#0F6E56', dark: '#00D4AA' },
    blue: { bg: '#E6F1FB', text: '#185FA5', dark: '#378ADD' },
    orange: { bg: '#FAECE7', text: '#993C1D', dark: '#D85A30' },
    amber: { bg: '#FAEEDA', text: '#854F0B', dark: '#EF9F27' },
    pink: { bg: '#FBEAF0', text: '#993556', dark: '#D4537E' },
    violet: { bg: '#EEEDFE', text: '#534AB7', dark: '#7C6AF7' },
    green: { bg: '#EAF3DE', text: '#3B6D11', dark: '#22C55E' },
    red: { bg: '#FCEBEB', text: '#A32D2D', dark: '#E24B4A' },
};
