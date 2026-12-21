import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AdminLayout from '../../Layouts/AdminLayout';
import { Users, Search, ShieldOff, ShieldCheck } from 'lucide-react';

export default function UsersPage({ users, meta }) {
    const [search, setSearch] = useState('');

    const handleSearch = (e) => {
        e.preventDefault();
        router.get('/admin/users', { search }, { preserveState: true });
    };

    const handleToggleBan = (userId, isBanned, isSelf) => {
        if (isSelf) {
            alert('Cannot ban another admin account.');
            return;
        }

        const action = isBanned ? 'unban' : 'ban';
        if (confirm(`Are you sure you want to ${action} User #${userId}?`)) {
            router.post(`/admin/users/${userId}/toggle-ban`);
        }
    };

    const userList = users?.data || users || [];

    return (
        <AdminLayout title="User Directory & Accounts">
            <Head title="Admin - Users" />

            <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 className="text-xl font-semibold text-white">User Accounts</h2>
                    <p className="text-sm text-zinc-400">Search users, inspect wallet balances, review KYC verification, and toggle account bans</p>
                </div>

                <form onSubmit={handleSearch} className="relative w-full sm:w-72">
                    <Search className="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-500" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search name or phone..."
                        className="w-full pl-10 pr-4 py-2 rounded-xl bg-zinc-900 border border-zinc-800 text-white placeholder-zinc-500 text-sm focus:outline-none focus:border-emerald-500"
                    />
                </form>
            </div>

            <div className="bg-zinc-900/90 border border-zinc-800 rounded-2xl overflow-hidden shadow-xl">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm text-zinc-300">
                        <thead className="bg-zinc-950/80 text-xs font-semibold text-zinc-400 uppercase tracking-wider border-b border-zinc-800">
                            <tr>
                                <th className="px-6 py-4">User ID</th>
                                <th className="px-6 py-4">Name</th>
                                <th className="px-6 py-4">Phone Number</th>
                                <th className="px-6 py-4">Balance</th>
                                <th className="px-6 py-4">KYC Status</th>
                                <th className="px-6 py-4">Account Status</th>
                                <th className="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-zinc-800/60">
                            {userList.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="px-6 py-12 text-center text-zinc-500">
                                        No user accounts found.
                                    </td>
                                </tr>
                            ) : (
                                userList.map((u) => (
                                    <tr key={u.id} className="hover:bg-zinc-800/30 transition-colors">
                                        <td className="px-6 py-4 font-mono font-bold text-white">#{u.id}</td>
                                        <td className="px-6 py-4 font-semibold text-white flex items-center gap-2">
                                            {u.name}
                                            {u.is_admin && (
                                                <span className="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                                    ADMIN
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-6 py-4 font-mono text-zinc-400">{u.phone}</td>
                                        <td className="px-6 py-4 font-bold text-emerald-400">KES {u.balance}</td>
                                        <td className="px-6 py-4">
                                            <span className={`px-2.5 py-1 rounded-full text-xs font-bold ${
                                                u.kyc_status === 'verified' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' :
                                                'bg-amber-500/20 text-amber-400 border border-amber-500/30'
                                            }`}>
                                                {u.kyc_status ? u.kyc_status.toUpperCase() : 'UNVERIFIED'}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4">
                                            <span className={`px-2.5 py-1 rounded-full text-xs font-bold ${
                                                u.is_banned ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' :
                                                'bg-zinc-800 text-zinc-300'
                                            }`}>
                                                {u.is_banned ? 'BANNED' : 'ACTIVE'}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            {!u.is_admin && (
                                                <button
                                                    onClick={() => handleToggleBan(u.id, u.is_banned, u.is_admin)}
                                                    className={`inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors border ${
                                                        u.is_banned
                                                            ? 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border-emerald-500/20'
                                                            : 'bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border-rose-500/20'
                                                    }`}
                                                >
                                                    {u.is_banned ? <ShieldCheck className="w-3.5 h-3.5" /> : <ShieldOff className="w-3.5 h-3.5" />}
                                                    {u.is_banned ? 'Unban Account' : 'Ban Account'}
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
