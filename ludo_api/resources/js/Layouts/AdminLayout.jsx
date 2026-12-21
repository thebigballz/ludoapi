import React, { useState } from 'react';
import { Link, usePage, router } from '@inertiajs/react';
import { Toaster, toast } from 'sonner';
import {
    LayoutDashboard,
    Gamepad2,
    ArrowUpRight,
    Users,
    ShieldAlert,
    LogOut,
    Menu,
    X,
    CircleDot
} from 'lucide-react';

export default function AdminLayout({ children, title }) {
    const { auth, flash } = usePage().props;
    const user = auth?.user;
    const [sidebarOpen, setSidebarOpen] = useState(false);

    // Show flash toasts if present
    React.useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
        if (flash?.message) toast.info(flash.message);
    }, [flash]);

    const navItems = [
        { name: 'Dashboard', href: '/admin/dashboard', icon: LayoutDashboard },
        { name: 'Tables & Games', href: '/admin/tables', icon: Gamepad2 },
        { name: 'Withdrawals', href: '/admin/withdrawals', icon: ArrowUpRight },
        { name: 'User Directory', href: '/admin/users', icon: Users },
        { name: 'Fraud & Risk', href: '/admin/fraud-flags', icon: ShieldAlert },
    ];

    const currentUrl = window.location.pathname;

    const handleLogout = (e) => {
        e.preventDefault();
        router.post('/admin/logout');
    };

    return (
        <div className="min-h-screen bg-zinc-950 text-zinc-100 flex flex-col md:flex-row antialiased selection:bg-emerald-500 selection:text-white">
            <Toaster position="top-right" theme="dark" richColors />

            {/* Mobile Header */}
            <div className="md:hidden flex items-center justify-between p-4 bg-zinc-900 border-b border-zinc-800">
                <div className="flex items-center gap-2">
                    <div className="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center text-zinc-950 font-bold">
                        <Gamepad2 className="w-5 h-5" />
                    </div>
                    <span className="font-bold text-lg text-white">Ludo Admin</span>
                </div>
                <button
                    onClick={() => setSidebarOpen(!sidebarOpen)}
                    className="p-2 rounded-lg bg-zinc-800 text-zinc-300 hover:text-white"
                >
                    {sidebarOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
                </button>
            </div>

            {/* Sidebar Navigation */}
            <aside className={`
                fixed inset-y-0 left-0 z-50 w-64 bg-zinc-900/95 backdrop-blur-md border-r border-zinc-800 p-6 flex flex-col justify-between transition-transform duration-200 ease-in-out md:static md:translate-x-0
                ${sidebarOpen ? 'translate-x-0' : '-translate-x-full'}
            `}>
                <div>
                    {/* Brand */}
                    <div className="hidden md:flex items-center gap-3 px-2 mb-8">
                        <div className="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-emerald-400 flex items-center justify-center text-zinc-950 shadow-lg shadow-emerald-500/20">
                            <Gamepad2 className="w-6 h-6 font-bold" />
                        </div>
                        <div>
                            <h1 className="font-bold text-xl tracking-tight text-white">Ludo Portal</h1>
                            <p className="text-xs text-emerald-400 font-medium flex items-center gap-1">
                                <CircleDot className="w-2 h-2 animate-pulse fill-emerald-400" /> System Online
                            </p>
                        </div>
                    </div>

                    {/* Navigation */}
                    <nav className="space-y-1.5">
                        <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider px-3 mb-2">Management</p>
                        {navItems.map((item) => {
                            const Icon = item.icon;
                            const isActive = currentUrl.startsWith(item.href);
                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    onClick={() => setSidebarOpen(false)}
                                    className={`
                                        flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-150
                                        ${isActive
                                            ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 shadow-sm'
                                            : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/60'}
                                    `}
                                >
                                    <Icon className={`w-4 h-4 ${isActive ? 'text-emerald-400' : 'text-zinc-400'}`} />
                                    {item.name}
                                </Link>
                            );
                        })}
                    </nav>
                </div>

                {/* User Info & Logout */}
                <div className="pt-4 border-t border-zinc-800">
                    <div className="flex items-center gap-3 px-2 mb-3">
                        <div className="w-9 h-9 rounded-full bg-zinc-800 border border-zinc-700 flex items-center justify-center font-bold text-emerald-400 text-sm">
                            {user?.name?.[0] || 'A'}
                        </div>
                        <div className="flex-1 min-w-0">
                            <p className="text-sm font-semibold text-white truncate">{user?.name || 'Admin User'}</p>
                            <p className="text-xs text-zinc-500 truncate">{user?.phone || ''}</p>
                        </div>
                    </div>
                    <button
                        onClick={handleLogout}
                        className="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-rose-400 hover:bg-rose-500/10 border border-rose-500/20 transition-colors"
                    >
                        <LogOut className="w-4 h-4" />
                        Sign Out
                    </button>
                </div>
            </aside>

            {/* Main Content Area */}
            <main className="flex-1 min-w-0 p-4 sm:p-6 md:p-8 overflow-y-auto">
                {title && (
                    <header className="mb-6">
                        <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-white">{title}</h1>
                    </header>
                )}
                {children}
            </main>
        </div>
    );
}
