import React from 'react';
import { Head, router } from '@inertiajs/react';
import AdminLayout from '../../Layouts/AdminLayout';
import { ArrowUpRight, CheckCircle, XCircle, RefreshCw, Clock } from 'lucide-react';

export default function Withdrawals({ withdrawals, meta }) {
    const handleApprove = (id) => {
        if (confirm(`Approve / Re-queue M-Pesa B2C payout for Withdrawal #${id}?`)) {
            router.post(`/admin/withdrawals/${id}/approve`);
        }
    };

    const handleReject = (id) => {
        if (confirm(`Reject Withdrawal #${id} and refund the user's wallet?`)) {
            router.post(`/admin/withdrawals/${id}/reject`);
        }
    };

    const withdrawalList = withdrawals?.data || withdrawals || [];

    return (
        <AdminLayout title="M-Pesa B2C Withdrawals">
            <Head title="Admin - Withdrawals" />

            <div className="mb-6">
                <h2 className="text-xl font-semibold text-white">Withdrawal Management</h2>
                <p className="text-sm text-zinc-400">Review pending M-Pesa B2C payout requests, retry failed transfers, or reject and refund</p>
            </div>

            <div className="bg-zinc-900/90 border border-zinc-800 rounded-2xl overflow-hidden shadow-xl">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm text-zinc-300">
                        <thead className="bg-zinc-950/80 text-xs font-semibold text-zinc-400 uppercase tracking-wider border-b border-zinc-800">
                            <tr>
                                <th className="px-6 py-4">ID</th>
                                <th className="px-6 py-4">User</th>
                                <th className="px-6 py-4">Phone Number</th>
                                <th className="px-6 py-4">Amount</th>
                                <th className="px-6 py-4">Status</th>
                                <th className="px-6 py-4">Date</th>
                                <th className="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-zinc-800/60">
                            {withdrawalList.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="px-6 py-12 text-center text-zinc-500">
                                        No withdrawal requests found.
                                    </td>
                                </tr>
                            ) : (
                                withdrawalList.map((wd) => (
                                    <tr key={wd.id} className="hover:bg-zinc-800/30 transition-colors">
                                        <td className="px-6 py-4 font-mono font-bold text-white">#{wd.id}</td>
                                        <td className="px-6 py-4 font-medium text-white">{wd.user}</td>
                                        <td className="px-6 py-4 font-mono text-zinc-400">{wd.phone}</td>
                                        <td className="px-6 py-4 font-bold text-amber-400">KES {wd.amount}</td>
                                        <td className="px-6 py-4">
                                            <span className={`px-2.5 py-1 rounded-full text-xs font-bold ${
                                                wd.status === 'success' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' :
                                                wd.status === 'pending' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' :
                                                'bg-rose-500/20 text-rose-400 border border-rose-500/30'
                                            }`}>
                                                {wd.status.toUpperCase()}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-xs text-zinc-400">{wd.created_at}</td>
                                        <td className="px-6 py-4 text-right space-x-2">
                                            {wd.status !== 'success' && (
                                                <button
                                                    onClick={() => handleApprove(wd.id)}
                                                    className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 text-xs font-medium border border-emerald-500/20 transition-colors"
                                                >
                                                    <RefreshCw className="w-3.5 h-3.5" />
                                                    {wd.status === 'pending' ? 'Approve' : 'Retry'}
                                                </button>
                                            )}
                                            {wd.status === 'pending' && (
                                                <button
                                                    onClick={() => handleReject(wd.id)}
                                                    className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-medium border border-rose-500/20 transition-colors"
                                                >
                                                    <XCircle className="w-3.5 h-3.5" />
                                                    Reject & Refund
                                                </button>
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
