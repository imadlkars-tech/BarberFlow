import React from 'react';
import { Link, usePage } from '@inertiajs/react';

export default function AdminLayout({ children }) {
    const { auth } = usePage().props || {};
    const admin = auth?.user;

    const navLinks = [
        { name: 'Dashboard', href: '/admin/dashboard', icon: '📊' },
        { name: 'User Management', href: '/admin/users', icon: '👥' },
        { name: 'Barber Fleet', href: '/admin/barbers', icon: '💈' },
        { name: 'Global Bookings', href: '/admin/reservations', icon: '📅' },
    ];

    return (
        <div className="min-h-screen flex bg-gray-50 dark:bg-[var(--color-background-dark)]">
            {/* Sidebar */}
            <aside className="w-72 bg-gray-900 text-white shadow-2xl flex flex-col">
                <div className="p-10">
                    <Link href="/admin/dashboard" className="text-2xl font-black tracking-tighter">
                        BARBER<span className="text-[var(--color-primary)]">FLOW</span>
                    </Link>
                    <div className="mt-2 text-[10px] font-black uppercase tracking-[0.3em] text-gray-500">Infrastructure Control</div>
                </div>
                
                <nav className="mt-10 flex-grow px-4">
                    {navLinks.map((link) => (
                        <Link 
                            key={link.name}
                            href={link.href} 
                            className="flex items-center space-x-4 px-6 py-4 rounded-2xl text-sm font-black uppercase tracking-widest text-gray-400 hover:text-white hover:bg-white/5 transition mb-2"
                        >
                            <span>{link.icon}</span>
                            <span>{link.name}</span>
                        </Link>
                    ))}
                </nav>

                <div className="p-10 border-t border-white/5">
                    <div className="flex items-center space-x-4 mb-6">
                        <div className="w-10 h-10 rounded-full bg-[var(--color-primary)] flex items-center justify-center font-black text-xs">
                            {admin?.name?.charAt(0) || 'A'}
                        </div>
                        <div>
                            <div className="text-xs font-black tracking-tight">{admin?.name}</div>
                            <div className="text-[10px] text-gray-500 font-bold uppercase tracking-widest">Root Admin</div>
                        </div>
                    </div>
                    <Link 
                        href="/logout" 
                        method="post" 
                        as="button" 
                        className="w-full py-4 rounded-xl border border-white/10 text-[10px] font-black uppercase tracking-widest text-gray-400 hover:bg-red-500 hover:text-white transition"
                    >
                        Terminate Session
                    </Link>
                </div>
            </aside>

            {/* Main Content */}
            <div className="flex-1 flex flex-col h-screen overflow-hidden">
                <main className="p-12 overflow-y-auto">
                    {children}
                </main>
            </div>
        </div>
    );
}
