import React from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link } from '@inertiajs/react';

export default function Services({ services = [] }) {
    return (
        <ClientLayout>
            <Head title="Our Services" />
            <div className="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="text-center mb-16">
                    <h1 className="text-4xl font-black text-gray-900 dark:text-white tracking-tighter mb-4">Premium <span className="text-[var(--color-primary)]">Services</span></h1>
                    <p className="text-gray-500 font-medium max-w-2xl mx-auto">Discover our range of professional grooming services designed to make you look and feel your best.</p>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
                    {services.map((service) => (
                        <div key={service.id} className="bg-white dark:bg-gray-800 rounded-[2rem] p-10 shadow-xl border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-all transform hover:-translate-y-2 group">
                            <div className="w-16 h-16 bg-[var(--color-primary)]/5 rounded-2xl flex items-center justify-center mb-8 group-hover:bg-[var(--color-primary)] transition duration-500">
                                <span className="text-2xl font-bold text-[var(--color-primary)] group-hover:text-white transition duration-500">✂</span>
                            </div>
                            <h3 className="text-2xl font-black text-gray-900 dark:text-white mb-4 tracking-tighter">{service.name}</h3>
                            <p className="text-gray-500 text-sm mb-8 leading-relaxed font-medium">{service.description}</p>
                            <div className="flex items-center justify-between mt-auto pt-8 border-t border-gray-50 dark:border-gray-700">
                                <span className="text-2xl font-black text-[var(--color-primary)]">${service.price}</span>
                                <span className="text-xs font-bold text-gray-400 uppercase tracking-widest">{service.duration_minutes} MIN</span>
                            </div>
                        </div>
                    ))}
                </div>

                <div className="mt-20 bg-gray-900 rounded-[3rem] p-12 text-center text-white relative overflow-hidden shadow-2xl">
                    <div className="relative z-10">
                        <h2 className="text-3xl font-black tracking-tighter mb-4">Ready for a fresh look?</h2>
                        <p className="text-gray-400 mb-8 max-w-md mx-auto font-medium">Book your preferred service with one of our master barbers today.</p>
                        <Link href="/barbers" className="bg-[var(--color-accent)] text-white px-10 py-4 rounded-2xl font-black text-sm uppercase tracking-widest hover:bg-red-700 transition shadow-xl inline-block">Book Now</Link>
                    </div>
                    {/* Background accent */}
                    <div className="absolute top-0 right-0 w-64 h-64 bg-[var(--color-primary)] opacity-10 blur-3xl rounded-full -translate-y-1/2 translate-x-1/2"></div>
                </div>
            </div>
        </ClientLayout>
    );
}
