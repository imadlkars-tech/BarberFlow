import React from 'react';
import BarberLayout from '../../Layouts/BarberLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

export default function CheckIn({ reservation }) {
    const { flash, errors } = usePage().props || {};
    const paymentStatus = reservation?.payment?.status || 'pending';
    const isPaid = ['paid', 'completed'].includes(paymentStatus);
    const isNoShow = Boolean(reservation?.no_show_marked_at);

    const confirm = () => {
        router.put(`/barber/reservations/${reservation.id}/check-in`, {
            qr_code: reservation.qr_code,
        });
    };

    return (
        <BarberLayout>
            <Head title="QR Check-in" />
            <div className="mx-auto max-w-2xl py-12">
                <div className="rounded-[2rem] border border-gray-100 bg-white p-8 shadow-2xl dark:border-gray-700 dark:bg-gray-800">
                    <div className="mb-8">
                        <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">QR check-in</div>
                        <h1 className="mt-2 text-3xl font-black tracking-tight text-gray-900 dark:text-white">
                            Reservation found
                        </h1>
                        <p className="mt-2 text-sm font-bold text-gray-500">
                            This QR belongs to an appointment with your shop.
                        </p>
                    </div>

                    {flash?.success && (
                        <div className="mb-6 rounded-2xl border border-green-200 bg-green-50 p-4 text-sm font-bold text-green-700">
                            {flash.success}
                        </div>
                    )}
                    {errors?.qr_code && (
                        <div className="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-700">
                            {errors.qr_code}
                        </div>
                    )}

                    <div className="space-y-4 rounded-2xl bg-gray-50 p-6 dark:bg-gray-900/50">
                        <Info label="Client" value={reservation?.user?.name || 'Client'} />
                        <Info label="Service" value={reservation?.hairstyle?.name || 'Haircut'} />
                        <Info label="Date" value={reservation?.reservation_date || '--'} />
                        <Info label="Time" value={`${reservation?.start_time || '--:--'} - ${reservation?.end_time || '--:--'}`} />
                        <Info label="Shop" value={reservation?.barber_shop?.name || 'Your shop'} />
                        <Info label="Total" value={`${parseFloat(reservation?.total_price || 0).toFixed(2)} MAD`} />
                        <Info label="Status" value={reservation?.checked_in_at ? 'Checked in' : reservation?.status} />
                        {isNoShow && <Info label="Arrival" value="No-show marked" tone="warning" />}
                        <Info label="Payment" value={isPaid ? 'Paid by bank card' : 'Card payment pending'} tone={isPaid ? 'success' : 'warning'} />
                    </div>

                    <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                        <button
                            type="button"
                            onClick={confirm}
                            disabled={Boolean(reservation?.checked_in_at || isNoShow)}
                            className={`flex-1 rounded-2xl px-6 py-4 text-xs font-black uppercase tracking-widest text-white shadow-lg transition ${
                                reservation?.checked_in_at || isNoShow
                                    ? 'bg-gray-300 cursor-not-allowed'
                                    : 'bg-emerald-600 hover:bg-emerald-700'
                            }`}
                        >
                            {reservation?.checked_in_at ? 'Already checked in' : (isNoShow ? 'Marked no-show' : 'Confirm check-in')}
                        </button>
                        <Link
                            href="/barber/reservations"
                            className="flex-1 rounded-2xl bg-gray-100 px-6 py-4 text-center text-xs font-black uppercase tracking-widest text-gray-700 transition hover:bg-gray-200 dark:bg-gray-900 dark:text-gray-200"
                        >
                            Back to reservations
                        </Link>
                    </div>
                </div>
            </div>
        </BarberLayout>
    );
}

function Info({ label, value, tone }) {
    const toneClass = {
        success: 'text-green-600 dark:text-green-400',
        warning: 'text-amber-600 dark:text-amber-400',
    };

    return (
        <div className="flex items-center justify-between gap-4">
            <span className="text-[10px] font-black uppercase tracking-widest text-gray-400">{label}</span>
            <span className={`text-right text-sm font-black ${toneClass[tone] || 'text-gray-900 dark:text-white'}`}>{value}</span>
        </div>
    );
}
