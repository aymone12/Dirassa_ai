export default function MetricCard({ icon: Icon, label, value, color = '#F5A623', trend }) {
    return (
        <div className="rounded-2xl border border-white/6 bg-[#16161F] p-5">
            <div className="flex items-start justify-between">
                <div>
                    <p className="text-xs font-medium uppercase tracking-wide text-[#6B6B7A]">{label}</p>
                    <p className="mt-1 text-2xl font-bold text-white">{value}</p>
                    {trend && (
                        <p className="mt-1 text-xs text-[#6B6B7A]">{trend}</p>
                    )}
                </div>
                {Icon && (
                    <div
                        className="rounded-xl p-2.5"
                        style={{ backgroundColor: color + '20' }}
                    >
                        <Icon size={20} style={{ color }} strokeWidth={1.5} />
                    </div>
                )}
            </div>
        </div>
    );
}
