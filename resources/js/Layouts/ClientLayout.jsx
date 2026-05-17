import React, { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import NotificationBell from '../Components/NotificationBell';

export default function ClientLayout({ children }) {
    const { auth } = usePage().props || {};
    const user = auth?.user;
    const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);

    const navLinks = [
        { name: 'Dashboard', href: '/dashboard' },
        { name: 'Find a Barber', href: '/barbers' },
        { name: 'My Appointments', href: '/reservations' },
        { name: 'Favorites', href: '/favorites' },
    ];

    return (
        <div className="min-h-screen bg-[var(--color-background)] dark:bg-[var(--color-background-dark)] flex flex-col">
            <nav className="bg-[var(--color-surface)] dark:bg-[var(--color-surface-dark)] border-b border-gray-100 dark:border-gray-800 sticky top-0 z-50 shadow-sm">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="flex justify-between h-20">
                        <div className="flex items-center">
                            <button 
                                onClick={() => setIsMobileMenuOpen(!isMobileMenuOpen)}
                                className="lg:hidden mr-4 p-2 rounded-xl bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-400"
                            >
                                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                            </button>
                            <div className="shrink-0 flex items-center">
                                <Link href="/dashboard" className="text-2xl font-black text-[var(--color-primary)] dark:text-white tracking-tighter">
                                    BARBER<span className="text-[var(--color-accent)]">FLOW</span>
                                </Link>
                            </div>
                            <div className="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex">
                                {navLinks.map((link) => (
                                    <Link 
                                        key={link.name}
                                        href={link.href} 
                                        className="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-bold leading-5 text-gray-500 hover:text-[var(--color-primary)] hover:border-[var(--color-primary)] focus:outline-none transition duration-150 ease-in-out uppercase tracking-widest"
                                    >
                                        {link.name}
                                    </Link>
                                ))}
                            </div>
                        </div>
                        <div className="hidden sm:flex sm:items-center sm:ml-6">
                            <div className="ml-3 relative">
                                {user ? (
                                    <div className="flex items-center space-x-6">
                                        <NotificationBell />
                                        <div className="flex flex-col items-end">
                                            <span className="text-xs font-bold text-gray-400 uppercase tracking-tighter">Welcome</span>
                                            <span className="text-sm font-bold text-gray-900 dark:text-gray-100">{user.name}</span>
                                        </div>
                                        <Link 
                                            href="/logout" 
                                            method="post" 
                                            as="button" 
                                            className="inline-flex items-center px-4 py-2 border border-transparent text-xs font-black rounded-lg text-white bg-[var(--color-accent)] hover:bg-red-700 transition uppercase"
                                        >
                                            Logout
                                        </Link>
                                    </div>
                                ) : (
                                    <div className="flex space-x-4">
                                        <Link href="/login" className="text-sm font-bold text-gray-700 dark:text-gray-300 hover:text-[var(--color-primary)] transition">Log in</Link>
                                        <Link href="/register" className="px-5 py-2.5 bg-[var(--color-primary)] text-white text-sm font-bold rounded-xl shadow-lg hover:shadow-xl transition">Join Now</Link>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </nav>
            
            {/* Mobile Menu Dropdown */}
            {isMobileMenuOpen && (
                <div className="lg:hidden bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-800 p-4 space-y-2 shadow-xl animate-in slide-in-from-top duration-300">
                    {navLinks.map((link) => (
                        <Link 
                            key={link.name}
                            href={link.href} 
                            onClick={() => setIsMobileMenuOpen(false)}
                            className="block px-6 py-4 rounded-2xl text-sm font-black uppercase tracking-widest text-gray-500 hover:text-[var(--color-primary)] hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                        >
                            {link.name}
                        </Link>
                    ))}
                </div>
            )}

            <main className="flex-grow">{children}</main>

            <footer className="bg-white dark:bg-gray-900 border-t border-gray-100 dark:border-gray-800 py-12">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                        <div className="text-xl font-bold text-gray-900 dark:text-white">
                            Barber<span className="text-[var(--color-accent)]">Flow</span>
                        </div>
                        <div className="text-sm text-gray-500 dark:text-gray-400">
                            © 2026 BarberFlow SaaS. All rights reserved. Built for professional barbers.
                        </div>
                        <div className="flex space-x-6">
                            <Link href="/services" className="text-sm text-gray-400 hover:text-gray-600">Services</Link>
                            <Link href="/favorites" className="text-sm text-gray-400 hover:text-gray-600">Favorites</Link>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    );
}
