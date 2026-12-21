import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AdminLayout from '../../Layouts/AdminLayout';
import {
    Users,
    Gamepad2,
    ArrowDownRight,
    ArrowUpRight,
    Coins,
    ShieldAlert,
    Plus,
    Clock,
    X,
    Sparkles
} from 'lucide-react';

export default function Dashboard({ metrics, recentGames }) {
    const [createModalOpen, setCreateModalOpen] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        stake_amount: '50',
        min_players: '2',
        max_players: '4',
    });

    const handleCreateSubmit = (e) => {
        e.preventDefault();
        post('/admin/tables/create', {
            onSuccess: () => {
                setCreateModalOpen(false);
                reset();
            },
        });
    };

    const metricCards = [
        { label: 'Registered Users', value: metrics.total_users, icon: Users, color: 'from-blue-500/20 to-blue-600/10', border: 'border-blue-500/30', text: 'text-blue-400' },
        { label: 'Active Live Matches', value: metrics.active_matches, icon: Gamepad2, color: 'from-emerald-500/20 to-emerald-600/10', border: 'border-emerald-500/30', text: 'text-emerald-400' },
        { label: 'Platform Fees Earned', value: `KES ${metrics.platform_fees}`, icon: Coins, color: 'from-amber-500/20 to-amber-600/10', border: 'border-amber-500/30', text: 'text-amber-400' },
        { label: 'Total Deposited', value: `KES ${metrics.total_deposited}`, icon: ArrowDownRight, color: 'from-emerald-500/20 to-emerald-600/10', border: 'border-emerald-500/30', text: 'text-emerald-400' },
        { label: 'Total Withdrawn', value: `KES ${metrics.total_withdrawn}`, icon: ArrowUpRight, color: 'from-purple-500/20 to-purple-600/10', border: 'border-purple-500/30', text: 'text-purple-400' },
        { label: 'Open Fraud Alerts', value: metrics.open_fraud_flags, icon: ShieldAlert, color: 'from-rose-500/20 to-rose-600/10', border: 'border-rose-500/30', text: 'text-rose-400' },
    ];

    return (
        <AdminLayout title="System Overview">
            <Head title="Admin Dashboard" />

            {/* Top Action Header */}
            <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
                <div>
                    <h2 className="text-xl font-semibold text-white">Executive Control Dashboard</h2>
                    <p className="text-sm text-zinc-400">Monitor live operations, platform revenue, and game activity</p>
                </div>
                <button
                    onClick={() => setCreateModalOpen(true)}
                    className="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-zinc-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition-all active:scale-95"
                >
                    <Plus className="w-4 h-4" />
                    Create Custom Table
                </button>
            </div>

            {/* Metrics Grid */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
                {metricCards.map((card, idx) => {
                    const Icon = card.icon;
                    return (
                        <div key={idx} className={`p-5 rounded-2xl bg-gradient-to-br ${card.color} border ${card.border} backdrop-blur-md`}>
                            <div className="flex items-center justify-between mb-3">
                                <span className="text-xs font-semibold uppercase tracking-wider text-zinc-400">{card.label}</span>
                                <div className={`p-2 rounded-xl bg-zinc-900/60 ${card.text}`}>
                                    <Icon className="w-5 h-5" />
                                </div>
                            </div>
                            <p className="text-2xl font-bold tracking-tight text-white">{card.value}</p>
                        </div>
                    );
                })}
            </div>

            {/* Recent Games Feed */}
            <div className="bg-zinc-900/80 border border-zinc-800 rounded-2xl p-6">
                <div className="flex items-center justify-between mb-6">
                    <h3 className="text-lg font-bold text-white flex items-center gap-2">
                        <Gamepad2 className="w-5 h-5 text-emerald-400" />
                        Live Game Activity
                    </h3>
                    <a href="/admin/tables" className="text-xs font-semibold text-emerald-400 hover:underline">View All Tables →</a>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    {recentGames.map((game) => (
                        <div key={game.id} className="p-4 rounded-xl bg-zinc-950 border border-zinc-800/80 flex flex-col justify-between">
                            <div className="flex items-center justify-between mb-3">
                                <div>
                                    <span className="text-xs text-zinc-500 font-mono">#{game.id}</span>
                                    <p className="text-sm font-bold text-white">KES {game.stake_amount.toFixed(2)} Stake</p>
                                </div>
                                <span className={`px-2.5 py-1 rounded-full text-xs font-bold ${
                                    game.status === 'active' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' :
                                    game.status === 'waiting' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' :
                                    'bg-zinc-800 text-zinc-400'
                                }`}>
                                    {game.status.toUpperCase()}
                                </span>
                            </div>
                            <div className="flex items-center justify-between text-xs text-zinc-400 pt-2 border-t border-zinc-900">
                                <span>{game.player_count}/{game.max_players} Players</span>
                                <span className="flex items-center gap-1"><Clock className="w-3 h-3" /> {game.created_at}</span>
                            </div>
                        </div>
                    ))}
                </div>
            </div>

            {/* Custom Table Creator Modal */}
            {createModalOpen && (
                <div className="fixed inset-y-0 right-0 left-0 z-50 flex items-center justify-center p-4 bg-zinc-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-md bg-zinc-900 border border-zinc-800 p-6 rounded-3xl shadow-2xl">
                        <div className="flex items-center justify-between mb-6">
                            <h3 className="text-lg font-bold text-white flex items-center gap-2">
                                <Sparkles className="w-5 h-5 text-emerald-400" />
                                Create Game Table
                            </h3>
                            <button onClick={() => setCreateModalOpen(false)} className="text-zinc-400 hover:text-white">
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        <form onSubmit={handleCreateSubmit} className="space-y-4">
                            <div>
                                <label className="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">Stake Amount (KES)</label>
                                <input
                                    type="number"
                                    min="0"
                                    step="10"
                                    value={data.stake_amount}
                                    onChange={(e) => setData('stake_amount', e.target.value)}
                                    className="w-full px-4 py-2.5 rounded-xl bg-zinc-950 border border-zinc-800 text-white focus:outline-none focus:border-emerald-500 text-sm"
                                    required
                                />
                                {errors.stake_amount && <p className="text-xs text-rose-400 mt-1">{errors.stake_amount}</p>}
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">Min Players</label>
                                    <select
                                        value={data.min_players}
                                        onChange={(e) => setData('min_players', e.target.value)}
                                        className="w-full px-4 py-2.5 rounded-xl bg-zinc-950 border border-zinc-800 text-white focus:outline-none focus:border-emerald-500 text-sm"
                                    >
                                        <option value="2">2 Players</option>
                                        <option value="3">3 Players</option>
                                        <option value="4">4 Players</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">Max Players</label>
                                    <select
                                        value={data.max_players}
                                        onChange={(e) => setData('max_players', e.target.value)}
                                        className="w-full px-4 py-2.5 rounded-xl bg-zinc-950 border border-zinc-800 text-white focus:outline-none focus:border-emerald-500 text-sm"
                                    >
                                        <option value="2">2 Players</option>
                                        <option value="3">3 Players</option>
                                        <option value="4">4 Players</option>
                                    </select>
                                </div>
                            </div>

                            <div className="flex justify-end gap-3 pt-4 border-t border-zinc-800">
                                <button
                                    type="button"
                                    onClick={() => setCreateModalOpen(false)}
                                    className="px-4 py-2 rounded-xl bg-zinc-800 text-zinc-300 hover:text-white text-sm font-medium"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-zinc-950 font-bold text-sm"
                                >
                                    {processing ? 'Creating...' : 'Create Table'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
