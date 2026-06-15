import { useRef, useState } from 'react';
import { FileText, Trash2, Upload, X } from 'lucide-react';
import axios from 'axios';

const TYPE_LABELS = {
    cours: 'Cours',
    exercice: 'Exercice',
    'résumé': 'Résumé',
    annale: 'Annale',
};

export default function DocumentUploader({ courseId, documents, onUploaded, onDeleted }) {
    const inputRef    = useRef(null);
    const [uploading, setUploading] = useState(false);
    const [error, setError]         = useState(null);
    const [docType, setDocType]     = useState('cours');

    const handleFileChange = async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;

        setError(null);
        setUploading(true);

        const form = new FormData();
        form.append('file', file);
        form.append('course_id', courseId);
        form.append('type', docType);

        try {
            const res = await axios.post('/api/documents/upload', form, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            onUploaded?.(res.data.data);
        } catch (err) {
            setError(err.response?.data?.message ?? 'Erreur lors du téléchargement.');
        } finally {
            setUploading(false);
            e.target.value = '';
        }
    };

    const handleDelete = async (docId) => {
        try {
            await axios.delete(`/api/documents/${docId}`);
            onDeleted?.(docId);
        } catch {
            setError('Impossible de supprimer le document.');
        }
    };

    return (
        <div className="space-y-3">
            {documents.length === 0 ? (
                <p className="text-sm font-semibold text-[#6B7280]">
                    Aucun document — ajoute tes fiches de cours ou résumés pour personnaliser la génération.
                </p>
            ) : (
                <div className="space-y-2">
                    {documents.map((doc) => (
                        <div
                            key={doc.id}
                            className="flex items-center gap-3 rounded-xl border border-[#E5EDF7] bg-white px-3 py-2"
                        >
                            <FileText size={16} className="shrink-0 text-[#2D8FFF]" />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-black text-[#10131A]">{doc.original_name}</p>
                                <p className="text-xs font-semibold text-[#6B7280]">
                                    {TYPE_LABELS[doc.type] ?? doc.type} · {(doc.size_bytes / 1024).toFixed(0)} KB
                                </p>
                            </div>
                            <button
                                onClick={() => handleDelete(doc.id)}
                                className="rounded-lg p-1 text-[#6B7280] transition-colors hover:text-[#EF4444]"
                            >
                                <Trash2 size={14} />
                            </button>
                        </div>
                    ))}
                </div>
            )}

            {error && (
                <p className="text-xs text-[#EF4444]">{error}</p>
            )}

            <div className="flex items-center gap-2">
                <select
                    value={docType}
                    onChange={(e) => setDocType(e.target.value)}
                    className="rounded-lg border border-[#E5EDF7] bg-[#F7FAFF] px-2 py-1.5 text-xs font-semibold text-[#10131A] focus:border-[#2D8FFF] focus:outline-none"
                >
                    {Object.entries(TYPE_LABELS).map(([val, label]) => (
                        <option key={val} value={val}>{label}</option>
                    ))}
                </select>

                <button
                    onClick={() => inputRef.current?.click()}
                    disabled={uploading}
                    className="flex items-center gap-1.5 rounded-xl border border-[#B8DCFF] bg-[#EAF4FF] px-3 py-1.5 text-xs font-black text-[#2D8FFF] transition hover:brightness-110 disabled:opacity-50"
                >
                    <Upload size={12} />
                    {uploading ? 'Téléchargement...' : 'Ajouter un PDF'}
                </button>

                <input
                    ref={inputRef}
                    type="file"
                    accept=".pdf"
                    className="hidden"
                    onChange={handleFileChange}
                />
            </div>
        </div>
    );
}
