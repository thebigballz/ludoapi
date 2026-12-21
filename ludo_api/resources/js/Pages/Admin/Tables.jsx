import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AdminLayout from '../../Layouts/AdminLayout';
import { Gamepad2, Plus, XCircle, Users, Clock, Sparkles, X } from 'lucide-react';

export default function Tables({ games, meta }) {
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

    const handleCancelGame = (gameId) => {
        if (confirm(`Are you sure you want to cancel Game #${gameId}? All held stakes will be refunded.`)) {
            router.post(`/admin/tables/${gameId}/cancel`);
        }
    };

    const tableList = games?.data || games || [];

    return (
        <AdminLayout title="Game Tables & Matches">
            <Head title="Admin - Tables" />

            {/* Header */}
            <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 className="text-xl font-semibold text-white">Table Management</h2>
                    <p className="text-sm text-zinc-400">View live matches, create custom stake tables, or cancel rooms</p>
                </div>
                <button
                    onClick={() => setCreateModalOpen(true)}
                    className="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-zinc-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition-all active:scale-95"
                >
                    <Plus className="w-4 h-4" />
                    Create Custom Table
                </button>
            </div>

            {/* Tables Data Table */}
            <div className="bg-zinc-900/90 border border-zinc-800 rounded-2xl overflow-hidden shadow-xl">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm text-zinc-300">
                        <thead className="bg-zinc-950/80 text-xs font-semibold text-zinc-400 uppercase tracking-wider border-b border-zinc-800">
                            <tr>
                                <th className="px-6 py-4">Game ID</th>
                                <th className="px-6 py-4">Room UUID</th>
                                <th className="px-6 py-4">Stake Amount</th>
                                <th className="px-6 py-4">Players</th>
                                <th className="px-6 py-4">Status</th>
                                <th className="px-6 py-4">Created At</th>
                                <th className="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-zinc-800/60">
                            {tableList.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="px-6 py-12 text-center text-zinc-500">
                                        No game tables found.
                                    </td>
                                </tr>
                            ) : (
                                tableList.map((game) => (
                                    <tr key={game.id} className="hover:bg-zinc-800/30 transition-colors">
                                        <td className="px-6 py-4 font-mono font-bold text-white">#{game.id}</td>
                                        <td className="px-6 py-4 font-mono text-xs text-zinc-400 truncate max-w-[140px]">{game.firebase_room_id}</td>
                                        <td className="px-6 py-4 font-bold text-emerald-400">KES {game.stake_amount}</td>
                                        <td className="px-6 py-4">
                                            <span className="flex items-center gap-1">
                                                <Users className="w-3.5 h-3.5 text-zinc-400" />
                                                {game.players?.length || 0}/{game.max_players}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4">
                                            <span className={`px-2.5 py-1 rounded-full text-xs font-bold ${
                                                game.status === 'active' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' :
                                                game.status === 'waiting' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' :
                                                'bg-zinc-800 text-zinc-400'
                                            }`}>
                                                {game.status.toUpperCase()}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-xs text-zinc-400">{game.started_at || 'Waiting'}</td>
                                        <td className="px-6 py-4 text-right">
                                            {(game.status === 'waiting' || game.status === 'active') && (
                                                <button
                                                    onClick={() => handleCancelGame(game.id)}
                                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-medium border border-rose-500/20 transition-colors"
                                                >
                                                    <XCircle className="w-3.5 h-3.5" />
                                                    Cancel & Refund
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

            {/* Custom Table Creator Modal */}
            {createModalOpen && (
                <div className="fixed inset-y-0 right-0 left-0 z-50 flex items-center justify-center p-4 bg-zinc-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-md bg-zinc-900 border border-zinc-800 p-6 rounded-3xl shadow-2xl">
                        <div className="flex items-center justify-between mb-6">
                            <h3 className="text-lg font-bold text-white flex items-center gap-2">
                                <Sparkles className="w-5 h-5 text-emerald-400" />
                                Create Custom Table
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
