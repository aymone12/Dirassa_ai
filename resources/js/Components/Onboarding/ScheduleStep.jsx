// resources/js/Components/Onboarding/ScheduleStep.jsx - Schedule upload and manual planning step.

import { useState } from 'react';
import { CalendarDays, UploadCloud } from 'lucide-react';
import Button from '@/Components/common/Button';
import Input from '@/Components/common/Input';

const days = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
const slots = ['Matin', 'Après-midi', 'Soir'];

export default function ScheduleStep({ onSubmit, loading }) {
    const [file, setFile] = useState(null);
    const [bacDate, setBacDate] = useState('');
    const [manualSlots, setManualSlots] = useState({});

    const toggleSlot = (day, slot) => {
        const key = `${day}-${slot}`;
        setManualSlots((current) => ({ ...current, [key]: !current[key] }));
    };

    const handleDrop = (event) => {
        event.preventDefault();
        setFile(event.dataTransfer.files?.[0] ?? null);
    };

    const handleSubmit = (event) => {
        event.preventDefault();
        onSubmit({ file, bacDate, manualSlots });
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <div>
                <h2 className="text-2xl font-bold text-[#1E1B4B]">Importe ton emploi du temps</h2>
                <p className="mt-2 text-sm text-[#6B7280]">
                    Ajoute une image ou un PDF, puis complète manuellement tes créneaux disponibles.
                </p>
            </div>

            <label
                onDragOver={(event) => event.preventDefault()}
                onDrop={handleDrop}
                className="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[#E5E3FF] bg-[#F8F7FF] px-6 py-10 text-center transition hover:border-[#5B6CF9]"
            >
                <input
                    type="file"
                    accept=".jpg,.jpeg,.png,.pdf"
                    className="hidden"
                    onChange={(event) => setFile(event.target.files?.[0] ?? null)}
                />
                <div className="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-[#5B6CF9]">
                    <UploadCloud size={28} />
                </div>
                <p className="font-bold text-[#1E1B4B]">
                    {file ? file.name : 'Glisse ton planning ici ou clique pour importer'}
                </p>
                <p className="mt-1 text-sm text-[#6B7280]">JPG, PNG ou PDF · maximum 10MB</p>
            </label>

            <Input
                type="date"
                label="Date de ton Bac"
                icon={CalendarDays}
                value={bacDate}
                onChange={(event) => setBacDate(event.target.value)}
                required
            />

            <div>
                <p className="mb-3 text-sm font-bold text-[#1E1B4B]">Disponibilités manuelles</p>
                <div className="overflow-x-auto rounded-2xl border border-[#E5E3FF] bg-white">
                    <div className="grid min-w-[620px] grid-cols-7">
                        <div className="bg-[#F8F7FF] p-3 text-xs font-bold text-[#6B7280]">Créneau</div>
                        {days.map((day) => (
                            <div key={day} className="bg-[#F8F7FF] p-3 text-center text-xs font-bold text-[#6B7280]">{day}</div>
                        ))}
                        {slots.map((slot) => (
                            <div key={slot} className="contents">
                                <div className="border-t border-[#E5E3FF] p-3 text-sm font-bold text-[#1E1B4B]">{slot}</div>
                                {days.map((day) => {
                                    const key = `${day}-${slot}`;
                                    return (
                                        <button
                                            key={key}
                                            type="button"
                                            onClick={() => toggleSlot(day, slot)}
                                            className={`border-t border-[#E5E3FF] p-3 text-sm font-bold transition ${manualSlots[key] ? 'bg-indigo-50 text-[#5B6CF9]' : 'text-[#9CA3AF] hover:bg-[#F8F7FF]'}`}
                                        >
                                            {manualSlots[key] ? '✓' : '+'}
                                        </button>
                                    );
                                })}
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            <Button type="submit" loading={loading} className="w-full">
                Analyser mon emploi du temps →
            </Button>
        </form>
    );
}
