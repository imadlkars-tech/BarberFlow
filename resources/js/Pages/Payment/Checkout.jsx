import React from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link } from '@inertiajs/react';

export default function Checkout({ reservation }) {
    return (
        <ClientLayout>
            <Head title="Checkout" />

            <div className="py-12 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="bg-white dark:bg-gray-800 rounded-[2rem] shadow-xl border border-gray-100 dark:border-gray-700 p-8">
                    <h1 className="text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                        Complete Payment
                    </h1>
                    <p className="mt-2 text-sm font-medium text-gray-500">
                        Confirm your appointment details before continuing.
                    </p>

                    <div className="mt-8 divide-y divide-gray-100 dark:divide-gray-700">
                        <div className="py-4 flex justify-between gap-6">
                            <span className="text-sm font-bold text-gray-500">Barber</span>
                            <span className="text-sm font-black text-gray-900 dark:text-white text-right">
                                {reservation?.barber?.user?.name || 'Barber'}
                            </span>
                        </div>
                        <div className="py-4 flex justify-between gap-6">
                            <span className="text-sm font-bold text-gray-500">Date</span>
                            <span className="text-sm font-black text-gray-900 dark:text-white text-right">
                                {reservation?.reservation_date || '--'}
                            </span>
                        </div>
                        <div className="py-4 flex justify-between gap-6">
                            <span className="text-sm font-bold text-gray-500">Time</span>
                            <span className="text-sm font-black text-gray-900 dark:text-white text-right">
                                {reservation?.start_time || '--:--'} - {reservation?.end_time || '--:--'}
                            </span>
                        </div>
                        <div className="py-4 flex justify-between gap-6">
                            <span className="text-sm font-bold text-gray-500">Total</span>
                            <span className="text-xl font-black text-[var(--color-primary)] text-right">
                                ${parseFloat(reservation?.total_price || 0).toFixed(2)}
                            </span>
                        </div>
                    </div>

                    <div className="mt-8 flex flex-col sm:flex-row gap-3">
                        <Link
                            href="/dashboard"
                            className="flex-1 text-center bg-[var(--color-primary)] text-white px-6 py-4 rounded-2xl font-black text-xs uppercase tracking-widest"
                        >
                            Back to Dashboard
                        </Link>
                        <Link
                            href="/reservations"
                            className="flex-1 text-center bg-gray-100 dark:bg-gray-900 text-gray-700 dark:text-gray-200 px-6 py-4 rounded-2xl font-black text-xs uppercase tracking-widest"
                        >
                            View Reservations
                        </Link>
                    </div>
                </div>
            </div>
        </ClientLayout>
    );
}
