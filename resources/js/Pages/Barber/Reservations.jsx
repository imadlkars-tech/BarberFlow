import React from 'react';
import BarberLayout from '../../Layouts/BarberLayout';
import { Head, router } from '@inertiajs/react';

export default function Reservations({ reservations = [] }) {
    const confirmReservation = (reservation) => {
        router.put(`/barber/reservations/${reservation.id}/confirm`, {}, { preserveScroll: true });
    };

    const exportCsv = () => {
        const header = ['Client', 'Email', 'Date', 'Start', 'End', 'Status'];
        const rows = reservations.map((res) => [
            res?.user?.name || '',
            res?.user?.email || '',
            res?.reservation_date || '',
            res?.start_time || '',
            res?.end_time || '',
            res?.status || '',
        ]);
        const csv = [header, ...rows]
            .map((row) => row.map((cell) => `"${String(cell).replace(/"/g, '""')}"`).join(','))
            .join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'barber-reservations.csv';
        link.click();
        URL.revokeObjectURL(url);
    };

    return (
        <BarberLayout>
            <Head title="Client Reservations" />
            <div className="py-8">
                <div className="mb-12 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-3xl font-black text-gray-900 dark:text-white tracking-tighter">
                            Client <span className="text-[var(--color-primary)]">Reservations</span>
                        </h1>
                        <p className="text-gray-500 font-medium mt-2">Manage and review all your professional bookings.</p>
                    </div>
                    <button
                        type="button"
                        onClick={exportCsv}
                        className="px-5 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-black uppercase tracking-widest text-gray-700 dark:text-gray-300 shadow-sm hover:shadow-md transition"
                    >
                        Export CSV
                    </button>
                </div>

                <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                    {reservations.length > 0 ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left border-collapse">
                                <thead>
                                    <tr className="bg-gray-50 dark:bg-gray-900/50 text-xs font-black text-gray-400 uppercase tracking-widest">
                                        <th className="px-8 py-6">Client Info</th>
                                        <th className="px-8 py-6">Date</th>
                                        <th className="px-8 py-6">Time</th>
                                        <th className="px-8 py-6">Status</th>
                                        <th className="px-8 py-6 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                    {reservations.map((res) => (
                                        <tr key={res.id} className="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition">
                                            <td className="px-8 py-6">
                                                <div className="flex items-center space-x-3">
                                                    <div className="w-10 h-10 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-gray-500 font-bold text-xs">
                                                        {res?.user?.name?.charAt(0) || 'U'}
                                                    </div>
                                                    <div>
                                                        <div className="text-sm font-black text-gray-900 dark:text-white">{res?.user?.name || 'User'}</div>
                                                        <div className="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">{res?.user?.email || ''}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-8 py-6">
                                                <span className="text-sm font-black text-gray-700 dark:text-gray-300">{res.reservation_date}</span>
                                            </td>
                                            <td className="px-8 py-6">
                                                <span className="text-sm font-bold text-gray-500">
                                                    {res?.start_time?.substring(0, 5) || '--:--'} - {res?.end_time?.substring(0, 5) || '--:--'}
                                                </span>
                                            </td>
                                            <td className="px-8 py-6">
                                                <span className={`px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-widest ${
                                                    res.status === 'confirmed' ? 'bg-green-100 text-green-700' :
                                                    res.status === 'cancelled' ? 'bg-red-100 text-red-700' :
                                                    'bg-yellow-100 text-yellow-700'
                                                }`}>
                                                    {res.status}
                                                </span>
                                            </td>
                                            <td className="px-8 py-6 text-right">
                                                <div className="flex justify-end space-x-2">
                                                    {res.status === 'pending' && (
                                                        <button
                                                            type="button"
                                                            onClick={() => confirmReservation(res)}
                                                            className="p-2 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-500 hover:text-green-600 transition"
                                                            aria-label="Confirm reservation"
                                                        >
                                                            ✓
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="p-20 text-center">
                            <p className="text-gray-400 font-bold uppercase tracking-widest leading-relaxed">
                                No reservations found yet.<br />Your schedule is currently empty.
                            </p>
                        </div>
                    )}
                </div>
            </div>
        </BarberLayout>
    );
}
