import React from 'react';
import { Head, router } from '@inertiajs/react';
import AdminLayout from '../../Layouts/AdminLayout';
import { ShieldAlert, CheckCircle2, ShieldOff, AlertTriangle } from 'lucide-react';

export default function FraudPage({ flags, meta }) {
    const handleResolve = (flagId, action) => {
        const text = action === 'ban' ? 'Ban User and Mark Flagged' : 'Clear Risk Flag';
        if (confirm(`Are you sure you want to ${text} for Flag #${flagId}?`)) {
            router.post(`/admin/fraud-flags/${flagId}/resolve`, { action });
        }
    };

    const flagList = flags?.data || flags || [];

    return (
        <AdminLayout title="Fraud & Risk Management">
            <Head title="Admin - Fraud Flags" />

            <div className="mb-6">
                <h2 className="text-xl font-semibold text-white">Security & Fraud Risk Alerts</h2>
                <p className="text-sm text-zinc-400">Review system-flagged risk activities (rapid deposits, withdrawal limits, win rate anomalies) and resolve or ban accounts</p>
            </div>

            <div className="bg-zinc-900/90 border border-zinc-800 rounded-2xl overflow-hidden shadow-xl">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm text-zinc-300">
                        <thead className="bg-zinc-950/80 text-xs font-semibold text-zinc-400 uppercase tracking-wider border-b border-zinc-800">
                            <tr>
                                <th className="px-6 py-4">Flag ID</th>
                                <th className="px-6 py-4">User</th>
                                <th className="px-6 py-4">Rule Triggered</th>
                                <th className="px-6 py-4">Severity</th>
                                <th className="px-6 py-4">Details</th>
                                <th className="px-6 py-4">Status</th>
                                <th className="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-zinc-800/60">
                            {flagList.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="px-6 py-12 text-center text-zinc-500">
                                        No active fraud risk flags found. System status healthy.
                                    </td>
                                </tr>
                            ) : (
                                flagList.map((f) => (
                                    <tr key={f.id} className="hover:bg-zinc-800/30 transition-colors">
                                        <td className="px-6 py-4 font-mono font-bold text-white">#{f.id}</td>
                                        <td className="px-6 py-4 font-semibold text-white">{f.user}</td>
                                        <td className="px-6 py-4 font-mono text-xs text-amber-400">{f.rule}</td>
                                        <td className="px-6 py-4">
                                            <span className={`px-2.5 py-1 rounded-full text-xs font-bold ${
                                                f.severity === 'high' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' :
                                                f.severity === 'medium' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' :
                                                'bg-zinc-800 text-zinc-300'
                                            }`}>
                                                {f.severity ? f.severity.toUpperCase() : 'MEDIUM'}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-xs text-zinc-400 max-w-xs truncate">{f.detail || 'Automated risk flag'}</td>
                                        <td className="px-6 py-4">
                                            <span className={`px-2.5 py-1 rounded-full text-xs font-bold ${
                                                f.status === 'open' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' :
                                                f.status === 'cleared' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' :
                                                'bg-zinc-800 text-zinc-400'
                                            }`}>
                                                {f.status.toUpperCase()}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-right space-x-2">
                                            {f.status === 'open' && (
                                                <>
                                                    <button
                                                        onClick={() => handleResolve(f.id, 'clear')}
                                                        className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 text-xs font-medium border border-emerald-500/20 transition-colors"
                                                    >
                                                        <CheckCircle2 className="w-3.5 h-3.5" />
                                                        Clear Flag
                                                    </button>
                                                    <button
                                                        onClick={() => handleResolve(f.id, 'ban')}
                                                        className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-medium border border-rose-500/20 transition-colors"
                                                    >
                                                        <ShieldOff className="w-3.5 h-3.5" />
                                                        Ban User
                                                    </button>
                                                </>
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </AdminLayout>
    );
}
