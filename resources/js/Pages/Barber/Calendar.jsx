import React, { useMemo, useState } from 'react';
import BarberLayout from '../../Layouts/BarberLayout';
import { Head } from '@inertiajs/react';

const HOURS = Array.from({ length: 14 }, (_, index) => index + 7);

export default function Calendar({ reservations = [], schedules = [], exceptions = [] }) {
    const [currentDate, setCurrentDate] = useState(new Date());

    const weekStart = useMemo(() => {
        const date = new Date(currentDate);
        date.setDate(date.getDate() - date.getDay());
        return date;
    }, [currentDate]);

    const weekDates = useMemo(() => {
        return Array.from({ length: 7 }, (_, index) => {
            const date = new Date(weekStart);
            date.setDate(weekStart.getDate() + index);
            return date;
        });
    }, [weekStart]);

    const reservationsByDate = useMemo(() => {
        return reservations.reduce((grouped, reservation) => {
            grouped[reservation.reservation_date] = grouped[reservation.reservation_date] || [];
            grouped[reservation.reservation_date].push(reservation);
            return grouped;
        }, {});
    }, [reservations]);

    const scheduleByDay = useMemo(() => {
        return schedules.reduce((mapped, schedule) => {
            mapped[schedule.day_of_week] = schedule;
            return mapped;
        }, {});
    }, [schedules]);

    const exceptionsByDate = useMemo(() => {
        return exceptions.reduce((mapped, exception) => {
            mapped[exception.exception_date] = exception;
            return mapped;
        }, {});
    }, [exceptions]);

    const navigateWeek = (direction) => {
        const date = new Date(currentDate);
        date.setDate(currentDate.getDate() + direction * 7);
        setCurrentDate(date);
    };

    const formatDate = (date) => date.toISOString().split('T')[0];

    const isToday = (date) => {
        const today = new Date();
        return date.toDateString() === today.toDateString();
    };

    const getSlotStatus = (date, hour) => {
        const dateStr = formatDate(date);
        const exception = exceptionsByDate[dateStr];
        const schedule = scheduleByDay[date.getDay()];

        if (exception && !exception.is_available) {
            return { type: 'blocked', data: exception };
        }

        if (!schedule || !schedule.is_available) {
            return 'closed';
        }

        const slotTime = `${String(hour).padStart(2, '0')}:00`;
        const startTime = exception?.is_available ? exception.start_time : schedule.start_time;
        const endTime = exception?.is_available ? exception.end_time : schedule.end_time;

        if (slotTime < startTime || slotTime >= endTime) {
            return exception?.is_available ? { type: 'blocked', data: { reason: exception.reason || 'Custom hours' } } : 'closed';
        }

        const reservation = (reservationsByDate[dateStr] || [])
            .find((item) => item.start_time?.startsWith(String(hour).padStart(2, '0')));

        if (reservation) {
            return { type: 'booked', data: reservation };
        }

        return 'available';
    };

    return (
        <BarberLayout>
            <Head title="Work Calendar" />

            <div className="py-6">
                <div className="mb-10 flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                    <div>
                        <h1 className="text-3xl font-black tracking-tighter text-gray-900 dark:text-white">
                            Work <span className="text-[var(--color-primary)]">Calendar</span>
                        </h1>
                        <p className="mt-1 font-medium text-gray-500">Visualize available, booked, closed, and blocked hours.</p>
                    </div>

                    <div className="flex items-center rounded-2xl border border-gray-100 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800">
                        <button onClick={() => navigateWeek(-1)} className="rounded-xl p-3 transition hover:bg-gray-50 dark:hover:bg-gray-700">
                            <span className="text-gray-400">&lt;</span>
                        </button>
                        <div className="px-6 text-sm font-black uppercase tracking-widest text-gray-700 dark:text-white">
                            {weekStart.toLocaleDateString('default', { month: 'short', day: 'numeric' })} - {weekDates[6].toLocaleDateString('default', { month: 'short', day: 'numeric', year: 'numeric' })}
                        </div>
                        <button onClick={() => navigateWeek(1)} className="rounded-xl p-3 transition hover:bg-gray-50 dark:hover:bg-gray-700">
                            <span className="text-gray-400">&gt;</span>
                        </button>
                    </div>
                </div>

                <div className="overflow-x-auto rounded-[2rem] border border-gray-100 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800">
                    <div className="grid min-w-[980px] grid-cols-8 divide-x divide-gray-100 dark:divide-gray-700">
                        <div className="border-b border-gray-100 bg-gray-50/50 p-4 dark:border-gray-700 dark:bg-gray-900/30"></div>

                        {weekDates.map((date) => (
                            <div key={date.toISOString()} className={`border-b border-gray-100 p-6 text-center dark:border-gray-700 ${isToday(date) ? 'bg-[var(--color-primary)]/5' : ''}`}>
                                <div className={`mb-2 text-[10px] font-black uppercase tracking-[0.2em] ${isToday(date) ? 'text-[var(--color-primary)]' : 'text-gray-400'}`}>
                                    {date.toLocaleDateString('default', { weekday: 'short' })}
                                </div>
                                <div className={`text-2xl font-black tracking-tighter ${isToday(date) ? 'text-[var(--color-primary)]' : 'text-gray-900 dark:text-white'}`}>
                                    {date.getDate()}
                                </div>
                            </div>
                        ))}

                        {HOURS.map((hour) => (
                            <React.Fragment key={hour}>
                                <div className="flex items-center justify-center border-b border-gray-50 bg-gray-50/30 p-4 dark:border-gray-800 dark:bg-gray-900/10">
                                    <span className="text-[10px] font-black uppercase tabular-nums text-gray-400">
                                        {String(hour).padStart(2, '0')}:00
                                    </span>
                                </div>

                                {weekDates.map((date) => {
                                    const status = getSlotStatus(date, hour);
                                    const isMuted = status === 'closed' || status?.type === 'blocked';

                                    return (
                                        <div
                                            key={`${date.toISOString()}-${hour}`}
                                            className={`relative min-h-[80px] border-b border-gray-50 p-2 transition-colors dark:border-gray-800 ${
                                                isMuted ? 'bg-gray-50/50 dark:bg-gray-900/20' : 'hover:bg-gray-50 dark:hover:bg-gray-700/30'
                                            }`}
                                        >
                                            {status?.type === 'booked' && (
                                                <div className={`h-full w-full rounded-2xl p-3 text-white shadow-lg ${
                                                    status.data.no_show_marked_at
                                                        ? 'bg-red-700'
                                                        : status.data.is_late
                                                            ? 'bg-red-600'
                                                            : 'bg-[var(--color-primary)]'
                                                }`}>
                                                    <div className="truncate text-[10px] font-black uppercase tracking-widest opacity-70">
                                                        {status.data.user?.name || 'Guest'}
                                                    </div>
                                                    <div className="mt-1 text-[10px] font-bold">
                                                        {status.data.no_show_marked_at ? 'No-show' : (status.data.is_late ? 'Late' : (status.data.status === 'confirmed' ? 'Confirmed' : 'Pending'))}
                                                    </div>
                                                </div>
                                            )}

                                            {status?.type === 'blocked' && (
                                                <div className="h-full w-full rounded-2xl border border-red-100 bg-red-50 p-3 text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                                                    <div className="truncate text-[10px] font-black uppercase tracking-widest">Blocked</div>
                                                    <div className="mt-1 line-clamp-2 text-[10px] font-bold">{status.data.reason || 'Vacation'}</div>
                                                </div>
                                            )}

                                            {status === 'closed' && (
                                                <div className="absolute inset-0 flex items-center justify-center opacity-10">
                                                    <span className="rotate-[-45deg] text-[10px] font-black uppercase tracking-tighter">Closed</span>
                                                </div>
                                            )}
                                        </div>
                                    );
                                })}
                            </React.Fragment>
                        ))}
                    </div>
                </div>

                <div className="mt-8 flex flex-wrap gap-6 px-4">
                    <LegendItem color="bg-[var(--color-primary)]" label="Reserved Slot" />
                    <LegendItem color="bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700" label="Available Hour" />
                    <LegendItem color="bg-gray-50 dark:bg-gray-900 opacity-50" label="Shop Closed" />
                    <LegendItem color="bg-red-50 border border-red-100" label="Blocked / Vacation" />
                </div>
            </div>
        </BarberLayout>
    );
}

function LegendItem({ color, label }) {
    return (
        <div className="flex items-center space-x-2">
            <div className={`h-4 w-4 rounded-lg shadow-sm ${color}`}></div>
            <span className="text-[10px] font-black uppercase tracking-widest text-gray-500">{label}</span>
        </div>
    );
}
