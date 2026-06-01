import React from 'react';
import BarberLayout from '../../Layouts/BarberLayout';
import { Head, router } from '@inertiajs/react';

export default function Reservations({ reservations = [] }) {
    const confirmReservation = (reservation) => {
        router.put(`/barber/reservations/${reservation.id}/confirm`, {}, { preserveScroll: true });
    };

    const checkInReservation = (reservation) => {
        router.visit(`/barber/check-in/${reservation.qr_code}`);
    };

    const markNoShow = (reservation) => {
        router.put(`/barber/reservations/${reservation.id}/no-show`, {}, { preserveScroll: true });
    };

    const exportCsv = () => {
        const header = ['Client', 'Email', 'Date', 'Start', 'End', 'Status', 'Arrival'];
        const rows = reservations.map((res) => [
            res?.user?.name || '',
            res?.user?.email || '',
            res?.reservation_date || '',
            res?.start_time || '',
            res?.end_time || '',
            res?.status || '',
            res?.checked_in_at ? 'checked_in' : (res?.no_show_marked_at ? 'no_show' : (res?.is_late ? 'late' : 'waiting')),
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
                        <p className="text-gray-500 font-medium mt-2">Manage bookings, QR check-ins, and late arrivals.</p>
                    </div>
                    <button
                        type="button"
                        onClick={exportCsv}
                        className="px-5 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-black uppercase tracking-widest text-gray-700 dark:text-gray-300 shadow-sm hover:shadow-md transition"
                    >
                        Export CSV
                    </button>
                </div>

                <div className="bg-white dark:bg-gray-800 rounded-[2rem] shadow-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                    {reservations.length > 0 ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left border-collapse">
                                <thead>
                                    <tr className="bg-gray-50 dark:bg-gray-900/50 text-xs font-black text-gray-400 uppercase tracking-widest">
                                        <th className="px-8 py-6">Client Info</th>
                                        <th className="px-8 py-6">Date</th>
                                        <th className="px-8 py-6">Time</th>
                                        <th className="px-8 py-6">Status</th>
                                        <th className="px-8 py-6">Arrival</th>
                                        <th className="px-8 py-6 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                    {reservations.map((res) => (
                                        <tr key={res.id} className={`${res.is_late || res.no_show_marked_at ? 'bg-red-50/70 dark:bg-red-950/20' : 'hover:bg-gray-50/50 dark:hover:bg-gray-700/30'} transition`}>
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
                                                    {res?.start_time || '--:--'} - {res?.end_time || '--:--'}
                                                </span>
                                            </td>
                                            <td className="px-8 py-6">
                                                <StatusBadge status={res.status} />
                                            </td>
                                            <td className="px-8 py-6">
                                                <ArrivalBadge reservation={res} />
                                            </td>
                                            <td className="px-8 py-6 text-right">
                                                <div className="flex justify-end space-x-2">
                                                    {!res.checked_in_at && res.status !== 'cancelled' && (
                                                        <button
                                                            type="button"
                                                            onClick={() => checkInReservation(res)}
                                                            className="px-3 py-2 rounded-lg bg-emerald-50 text-[10px] font-black uppercase tracking-widest text-emerald-700 hover:bg-emerald-100 transition"
                                                        >
                                                            Verify QR
                                                        </button>
                                                    )}
                                                    {res.can_mark_no_show && (
                                                        <button
                                                            type="button"
                                                            onClick={() => markNoShow(res)}
                                                            className="px-3 py-2 rounded-lg bg-red-600 text-[10px] font-black uppercase tracking-widest text-white hover:bg-red-700 transition"
                                                        >
                                                            No-show
                                                        </button>
                                                    )}
                                                    {res.status === 'pending' && (
                                                        <button
                                                            type="button"
                                                            onClick={() => confirmReservation(res)}
                                                            className="px-3 py-2 rounded-lg bg-gray-50 dark:bg-gray-700 text-[10px] font-black uppercase tracking-widest text-gray-500 hover:text-green-600 transition"
                                                        >
                                                            Confirm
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

function StatusBadge({ status }) {
    const className = status === 'confirmed'
        ? 'bg-green-100 text-green-700'
        : status === 'cancelled'
            ? 'bg-red-100 text-red-700'
            : 'bg-yellow-100 text-yellow-700';

    return (
        <span className={`px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-widest ${className}`}>
            {status}
        </span>
    );
}

function ArrivalBadge({ reservation }) {
    if (reservation.checked_in_at) {
        return (
            <span className="px-4 py-1.5 rounded-xl bg-emerald-100 text-[10px] font-black uppercase tracking-widest text-emerald-700">
                Checked in
            </span>
        );
    }

    if (reservation.no_show_marked_at) {
        return (
            <span className="px-4 py-1.5 rounded-xl bg-red-600 text-[10px] font-black uppercase tracking-widest text-white">
                No-show
            </span>
        );
    }

    if (reservation.is_late) {
        return (
            <span className="px-4 py-1.5 rounded-xl bg-red-100 text-[10px] font-black uppercase tracking-widest text-red-700">
                Late since {reservation.late_since || ''}
            </span>
        );
    }

    return (
        <span className="px-4 py-1.5 rounded-xl bg-gray-100 text-[10px] font-black uppercase tracking-widest text-gray-500">
            Waiting
        </span>
    );
}
