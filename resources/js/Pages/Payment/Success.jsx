import React from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link } from '@inertiajs/react';

export default function Success({ reservation }) {
    return (
        <ClientLayout>
            <Head title="Payment Success" />

            <div className="py-12 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="bg-white dark:bg-gray-800 rounded-[2rem] shadow-xl border border-gray-100 dark:border-gray-700 p-8 text-center">
                    <div className="mx-auto w-16 h-16 rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 flex items-center justify-center text-2xl font-black">
                        OK
                    </div>
                    <h1 className="mt-6 text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                        Payment Confirmed
                    </h1>
                    <p className="mt-2 text-sm font-medium text-gray-500">
                        Your reservation with {reservation?.barber?.user?.name || 'your barber'} is ready.
                    </p>

                    <div className="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                        <Link
                            href="/dashboard"
                            className="bg-[var(--color-primary)] text-white px-8 py-4 rounded-2xl font-black text-xs uppercase tracking-widest"
                        >
                            Dashboard
                        </Link>
                        <Link
                            href="/reservations"
                            className="bg-gray-100 dark:bg-gray-900 text-gray-700 dark:text-gray-200 px-8 py-4 rounded-2xl font-black text-xs uppercase tracking-widest"
                        >
                            Reservations
                        </Link>
                    </div>
                </div>
            </div>
        </ClientLayout>
    );
}
