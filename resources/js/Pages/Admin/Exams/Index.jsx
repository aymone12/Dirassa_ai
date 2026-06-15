import { Head } from '@inertiajs/react';
import axios from 'axios';
import { Edit3, FileText, Plus, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import Button from '@/Components/common/Button';
import Card from '@/Components/common/Card';
import Toast from '@/Components/common/Toast';

const emptyForm = {
    subject_id: '',
    title: '',
    description: '',
    pdf_url: '',
    correction_pdf_url: '',
    academic_level: '1ere_bac',
    track: 'regional',
    exam_year: new Date().getFullYear(),
    national_average: '',
    session: 'normale',
    file_path: '',
    region: 'Régional',
    exam_type: 'regionale',
};

function sectionTitle(key) {
    return key === 'regional'
        ? "L'Examen Régional (Fin de 1ère Année Bac)"
        : "L'Examen National (2ème Année Bac)";
}

function normalizeForm(exam) {
    if (!exam) return emptyForm;

    return {
        subject_id: exam.subject_id ?? '',
        title: exam.title ?? '',
        description: exam.description ?? '',
        pdf_url: exam.pdf_url ?? '',
        correction_pdf_url: exam.correction_pdf_url ?? '',
        academic_level: exam.academic_level ?? '1ere_bac',
        track: exam.track ?? (exam.academic_level === '1ere_bac' ? 'regional' : ''),
        exam_year: exam.exam_year ?? new Date().getFullYear(),
        national_average: exam.national_average ?? '',
        session: exam.session ?? 'normale',
        file_path: exam.file_path ?? '',
        region: exam.region ?? (exam.academic_level === '1ere_bac' ? 'Régional' : 'National'),
        exam_type: exam.exam_type ?? (exam.academic_level === '1ere_bac' ? 'regionale' : 'nationale'),
    };
}

export default function AdminExamsIndex() {
    const [sections, setSections] = useState({ regional: [], national: [] });
    const [subjects, setSubjects] = useState([]);
    const [form, setForm] = useState(emptyForm);
    const [editingExam, setEditingExam] = useState(null);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [toast, setToast] = useState(null);

    const currentSubjects = useMemo(() => {
        const regionalSlugs = ['arabe', 'islamic', 'francais', 'histoire-geographie'];
        const nationalSlugs = ['pc', 'math', 'svt', 'philo', 'anglais'];
        const allowed = form.academic_level === '1ere_bac' ? regionalSlugs : nationalSlugs;

        return subjects.filter((subject) => allowed.includes(subject.slug));
    }, [subjects, form.academic_level]);

    const load = async () => {
        setLoading(true);
        try {
            const response = await axios.get('/api/admin/exams', { silent: true });
            const data = response.data.data ?? {};
            setSections({ regional: data.regional ?? [], national: data.national ?? [] });
            setSubjects(data.subjects ?? []);
        } catch (error) {
            setToast({ type: 'error', title: 'Erreur', message: 'Impossible de charger les examens.' });
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => { load(); }, []);

    const updateField = (field, value) => {
        setForm((current) => {
            const next = { ...current, [field]: value };

            if (field === 'academic_level') {
                next.exam_type = value === '1ere_bac' ? 'regionale' : 'nationale';
                next.track = value === '1ere_bac' ? 'regional' : '';
                next.region = value === '1ere_bac' ? 'Régional' : 'National';
                next.subject_id = '';
            }

            return next;
        });
    };

    const reset = () => {
        setEditingExam(null);
        setForm(emptyForm);
    };

    const submit = async (event) => {
        event.preventDefault();
        setSaving(true);

        try {
            if (editingExam) {
                await axios.put(`/api/admin/exams/${editingExam.id}`, form);
            } else {
                await axios.post('/api/admin/exams', form);
            }

            setToast({ type: 'success', title: 'Succès', message: editingExam ? 'Examen mis à jour.' : 'Examen créé.' });
            reset();
            await load();
        } catch (error) {
            setToast({ type: 'error', title: 'Erreur', message: 'Vérifiez les champs puis réessayez.' });
        } finally {
            setSaving(false);
        }
    };

    const edit = (exam) => {
        setEditingExam(exam);
        setForm(normalizeForm(exam));
    };

    const remove = async (exam) => {
        if (!window.confirm(`Supprimer ${exam.title} ?`)) return;

        await axios.delete(`/api/admin/exams/${exam.id}`);
        setToast({ type: 'success', title: 'Supprimé', message: 'Examen supprimé.' });
        await load();
    };

    return (
        <AppLayout title="Gestion des examens">
            <Head title="Gestion des examens — Dirassa AI" />
            <div className="mx-auto max-w-7xl space-y-6">
                <header>
                    <p className="text-sm font-bold uppercase tracking-[0.24em] text-[#5B6CF9]">Admin</p>
                    <h1 className="mt-2 text-3xl font-black text-[#1E1B4B]">Gestion des examens</h1>
                    <p className="mt-2 text-sm font-semibold text-[#6B7280]">Créez et classez les examens par niveau scolaire pour contrôler ce que chaque étudiant voit.</p>
                </header>

                {toast && <Toast type={toast.type} title={toast.title} message={toast.message} />}

                <Card>
                    <form onSubmit={submit} className="grid gap-4 lg:grid-cols-2">
                        <div className="lg:col-span-2 flex items-center gap-2">
                            <Plus size={18} className="text-[#5B6CF9]" />
                            <h2 className="text-xl font-black text-[#1E1B4B]">{editingExam ? 'Modifier un examen' : 'Créer un examen'}</h2>
                        </div>
                        <select value={form.academic_level} onChange={(event) => updateField('academic_level', event.target.value)} className="rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold">
                            <option value="1ere_bac">1ère Année Bac — Examen Régional</option>
                            <option value="2eme_bac">2ème Année Bac — Examen National</option>
                        </select>
                        <select value={form.subject_id} onChange={(event) => updateField('subject_id', event.target.value)} className="rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold" required>
                            <option value="">Matière</option>
                            {currentSubjects.map((subject) => <option key={subject.id} value={subject.id}>{subject.name}</option>)}
                        </select>
                        <input value={form.title} onChange={(event) => updateField('title', event.target.value)} className="rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold" placeholder="Titre" required />
                        <input value={form.exam_year} onChange={(event) => updateField('exam_year', event.target.value)} type="number" className="rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold" placeholder="Année" />
                        <select value={form.session} onChange={(event) => updateField('session', event.target.value)} className="rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold">
                            <option value="normale">Session normale</option>
                            <option value="rattrapage">Session rattrapage</option>
                        </select>
                        <input value={form.pdf_url} onChange={(event) => updateField('pdf_url', event.target.value)} className="rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold" placeholder="URL PDF" />
                        <input value={form.correction_pdf_url} onChange={(event) => updateField('correction_pdf_url', event.target.value)} className="rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold" placeholder="URL correction PDF" />
                        <input value={form.file_path} onChange={(event) => updateField('file_path', event.target.value)} className="rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold" placeholder="Chemin fichier privé" />
                        <textarea value={form.description ?? ''} onChange={(event) => updateField('description', event.target.value)} className="min-h-24 rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold lg:col-span-2" placeholder="Description" />
                        <div className="flex flex-wrap gap-3 lg:col-span-2">
                            <Button type="submit" loading={saving}>{editingExam ? 'Enregistrer' : 'Créer'}</Button>
                            {editingExam && <Button type="button" variant="ghost" onClick={reset}>Annuler</Button>}
                        </div>
                    </form>
                </Card>

                {['regional', 'national'].map((section) => (
                    <section key={section} className="space-y-3">
                        <h2 className="text-2xl font-black text-[#1E1B4B]">{sectionTitle(section)}</h2>
                        {loading ? (
                            <Card>Chargement...</Card>
                        ) : sections[section].length === 0 ? (
                            <Card>Aucun examen dans cette catégorie.</Card>
                        ) : (
                            <div className="grid gap-4 lg:grid-cols-2">
                                {sections[section].map((exam) => (
                                    <Card key={exam.id}>
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <div className="mb-3 flex flex-wrap items-center gap-2">
                                                    <span className="rounded-full bg-[#EDE9FE] px-3 py-1 text-xs font-black text-[#5B6CF9]">{exam.subject?.name}</span>
                                                    <span className="rounded-full bg-[#F8F7FF] px-3 py-1 text-xs font-black text-[#6B7280]">{exam.exam_year}</span>
                                                    <span className="rounded-full bg-[#F8F7FF] px-3 py-1 text-xs font-black capitalize text-[#6B7280]">{exam.session}</span>
                                                </div>
                                                <h3 className="font-black text-[#1E1B4B]"><FileText size={16} className="mr-2 inline" />{exam.title}</h3>
                                                <p className="mt-2 text-sm text-[#6B7280]">{exam.description}</p>
                                            </div>
                                            <div className="flex gap-2">
                                                <button type="button" onClick={() => edit(exam)} className="rounded-xl bg-[#EAF4FF] p-2 text-[#2D8FFF]" aria-label="Modifier" title="Modifier"><Edit3 size={16} /></button>
                                                <button type="button" onClick={() => remove(exam)} className="rounded-xl bg-[#FEF2F2] p-2 text-[#B91C1C]" aria-label="Supprimer" title="Supprimer"><Trash2 size={16} /></button>
                                            </div>
                                        </div>
                                    </Card>
                                ))}
                            </div>
                        )}
                    </section>
                ))}
            </div>
        </AppLayout>
    );
}
