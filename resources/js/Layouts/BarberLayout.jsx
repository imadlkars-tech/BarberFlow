import React, { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import NotificationBell from '../Components/NotificationBell';

export default function BarberLayout({ children }) {
    const { auth } = usePage().props || {};
    const barber = auth?.user;
    const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);

    const navLinks = [
        { name: 'Dashboard', href: '/barber/dashboard' },
        { name: 'Calendar', href: '/barber/calendar' },
        { name: 'Schedule', href: '/barber/schedule' },
        { name: 'Reservations', href: '/barber/reservations' },
    ];

    return (
        <div className="min-h-screen bg-gray-50 dark:bg-[var(--color-background-dark)] flex flex-col">
            <nav className="bg-white dark:bg-[var(--color-surface-dark)] border-b border-gray-200 dark:border-gray-800 sticky top-0 z-50 shadow-sm">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="flex justify-between h-20">
                        <div className="flex items-center">
                            <button 
                                onClick={() => setIsMobileMenuOpen(!isMobileMenuOpen)}
                                className="sm:hidden mr-4 p-2 rounded-xl bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-400"
                            >
                                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                            </button>
                            <Link href="/barber/dashboard" className="text-2xl font-black text-[var(--color-primary)] dark:text-white tracking-tighter">
                                BARBER<span className="text-[var(--color-accent)]">FLOW</span>
                                <span className="ml-2 px-2 py-0.5 bg-gray-100 dark:bg-gray-800 text-[10px] font-bold text-gray-500 rounded uppercase tracking-widest">Pro</span>
                            </Link>
                            <div className="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex">
                                {navLinks.map((link) => (
                                    <Link 
                                        key={link.name}
                                        href={link.href} 
                                        className="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-xs font-black leading-5 text-gray-500 hover:text-[var(--color-primary)] hover:border-[var(--color-primary)] focus:outline-none transition uppercase tracking-widest"
                                    >
                                        {link.name}
                                    </Link>
                                ))}
                            </div>
                        </div>
                        <div className="flex items-center space-x-6">
                            <NotificationBell />
                            <div className="hidden md:flex flex-col items-end">
                                <span className="text-xs font-bold text-gray-400 uppercase tracking-tighter">Barber Profile</span>
                                <span className="text-sm font-bold text-gray-900 dark:text-gray-100">{barber?.name || 'Barber'}</span>
                            </div>
                            <Link 
                                href="/logout" 
                                method="post" 
                                as="button" 
                                className="inline-flex items-center px-4 py-2 border border-gray-200 dark:border-gray-700 text-xs font-black rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition uppercase"
                            >
                                Logout
                            </Link>
                        </div>
                    </div>
                </div>
            </nav>
            
            {/* Mobile Menu Dropdown */}
            {isMobileMenuOpen && (
                <div className="sm:hidden bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-800 p-4 space-y-2 shadow-xl">
                    {navLinks.map((link) => (
                        <Link 
                            key={link.name}
                            href={link.href} 
                            onClick={() => setIsMobileMenuOpen(false)}
                            className="block px-6 py-4 rounded-xl text-xs font-black uppercase tracking-widest text-gray-500 hover:text-[var(--color-primary)] hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                        >
                            {link.name}
                        </Link>
                    ))}
                </div>
            )}

            <main className="flex-grow max-w-7xl mx-auto w-full py-8 px-4 sm:px-6 lg:px-8">
                {children}
            </main>

            <footer className="bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 py-8">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs font-bold text-gray-400 uppercase tracking-widest">
                    BarberFlow Professional Dashboard &copy; 2026
                </div>
            </footer>
        </div>
    );
}
