import React, { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import NotificationBell from '../Components/NotificationBell';

export default function AdminLayout({ children }) {
    const { auth } = usePage().props || {};
    const admin = auth?.user;
    const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);

    const navLinks = [
        { name: 'Dashboard', href: '/admin/dashboard', icon: '📊' },
        { name: 'User Management', href: '/admin/users', icon: '👥' },
        { name: 'Barber Fleet', href: '/admin/barbers', icon: '💈' },
        { name: 'Global Bookings', href: '/admin/reservations', icon: '📅' },
    ];

    return (
        <div className="min-h-screen flex bg-gray-50 dark:bg-[var(--color-background-dark)]">
            {/* Sidebar - Responsive */}
            <aside className={`
                fixed inset-y-0 left-0 z-[60] w-72 bg-gray-900 text-white shadow-2xl flex flex-col transform transition-transform duration-300 ease-in-out
                lg:relative lg:translate-x-0 ${isMobileMenuOpen ? 'translate-x-0' : '-translate-x-full'}
            `}>
                <div className="p-10 flex justify-between items-center">
                    <div>
                        <Link href="/admin/dashboard" className="text-2xl font-black tracking-tighter">
                            BARBER<span className="text-[var(--color-primary)]">FLOW</span>
                        </Link>
                        <div className="mt-2 text-[10px] font-black uppercase tracking-[0.3em] text-gray-500">Infrastructure Control</div>
                    </div>
                    <button onClick={() => setIsMobileMenuOpen(false)} className="lg:hidden text-gray-400 hover:text-white">✕</button>
                </div>
                
                <nav className="mt-10 flex-grow px-4 overflow-y-auto">
                    {navLinks.map((link) => (
                        <Link 
                            key={link.name}
                            href={link.href} 
                            onClick={() => setIsMobileMenuOpen(false)}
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
                        <div className="overflow-hidden">
                            <div className="text-xs font-black tracking-tight truncate">{admin?.name}</div>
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

            {/* Mobile Overlay */}
            {isMobileMenuOpen && (
                <div 
                    className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 lg:hidden"
                    onClick={() => setIsMobileMenuOpen(false)}
                ></div>
            )}

            {/* Main Content */}
            <div className="flex-1 flex flex-col h-screen overflow-hidden">
                <header className="h-20 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between lg:justify-end px-6 lg:px-12 space-x-6">
                    <button 
                        onClick={() => setIsMobileMenuOpen(true)}
                        className="lg:hidden p-2 rounded-xl bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-400"
                    >
                        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                    </button>
                    <div className="flex items-center space-x-6">
                        <NotificationBell />
                        <div className="hidden sm:block text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">System Status: <span className="text-green-500">Online</span></div>
                    </div>
                </header>
                <main className="p-12 overflow-y-auto">
                    {children}
                </main>
            </div>
        </div>
    );
}
