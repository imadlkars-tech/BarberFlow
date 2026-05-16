import React, { useState, useMemo } from 'react';
import BarberLayout from '../../Layouts/BarberLayout';
import { Head } from '@inertiajs/react';

const HOURS = Array.from({ length: 14 }, (_, i) => i + 7); // 7 AM to 8 PM

export default function Calendar({ reservations = [], schedules = [] }) {
    const [currentDate, setCurrentDate] = useState(new Date());

    // Calculate the start of the week (Sunday)
    const weekStart = useMemo(() => {
        const date = new Date(currentDate);
        const day = date.getDay();
        const diff = date.getDate() - day;
        return new Date(date.setDate(diff));
    }, [currentDate]);

    // Generate dates for the week
    const weekDates = useMemo(() => {
        return Array.from({ length: 7 }, (_, i) => {
            const date = new Date(weekStart);
            date.setDate(weekStart.getDate() + i);
            return date;
        });
    }, [weekStart]);

    const navigateWeek = (direction) => {
        const newDate = new Date(currentDate);
        newDate.setDate(currentDate.getDate() + direction * 7);
        setCurrentDate(newDate);
    };

    const isToday = (date) => {
        const today = new Date();
        return date.getDate() === today.getDate() &&
            date.getMonth() === today.getMonth() &&
            date.getFullYear() === today.getFullYear();
    };

    const formatDate = (date) => {
        return date.toISOString().split('T')[0];
    };

    // Group reservations by date
    const reservationsByDate = useMemo(() => {
        const grouped = {};
        reservations.forEach(res => {
            if (!grouped[res.reservation_date]) {
                grouped[res.reservation_date] = [];
            }
            grouped[res.reservation_date].push(res);
        });
        return grouped;
    }, [reservations]);

    // Map schedule by day of week
    const scheduleByDay = useMemo(() => {
        const mapped = {};
        schedules.forEach(s => {
            mapped[s.day_of_week] = s;
        });
        return mapped;
    }, [schedules]);

    const getSlotStatus = (date, hour) => {
        const dateStr = formatDate(date);
        const dayOfWeek = date.getDay();
        const schedule = scheduleByDay[dayOfWeek];
        
        if (!schedule || !schedule.is_available) return 'closed';
        
        const timeStr = `${String(hour).padStart(2, '0')}:00`;
        if (timeStr < schedule.start_time || timeStr >= schedule.end_time) return 'closed';
        
        const dayReservations = reservationsByDate[dateStr] || [];
        const res = dayReservations.find(r => r.start_time.startsWith(String(hour).padStart(2, '0')));
        
        if (res) return { type: 'booked', data: res };
        
        return 'available';
    };

    return (
        <BarberLayout>
            <Head title="Work Calendar" />
            
            <div className="py-6">
                <div className="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-6">
                    <div>
                        <h1 className="text-3xl font-black text-gray-900 dark:text-white tracking-tighter">Work <span className="text-[var(--color-primary)]">Calendar</span></h1>
                        <p className="text-gray-500 font-medium mt-1">Visualize your schedule and managed bookings.</p>
                    </div>
                    
                    <div className="flex items-center bg-white dark:bg-gray-800 p-2 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700">
                        <button onClick={() => navigateWeek(-1)} className="p-3 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-xl transition">
                            <span className="text-gray-400">←</span>
                        </button>
                        <div className="px-6 text-sm font-black uppercase tracking-widest text-gray-700 dark:text-white">
                            {weekStart.toLocaleDateString('default', { month: 'short', day: 'numeric' })} — {weekDates[6].toLocaleDateString('default', { month: 'short', day: 'numeric', year: 'numeric' })}
                        </div>
                        <button onClick={() => navigateWeek(1)} className="p-3 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-xl transition">
                            <span className="text-gray-400">→</span>
                        </button>
                    </div>
                </div>

                <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div className="grid grid-cols-8 divide-x divide-gray-100 dark:divide-gray-700">
                        {/* Hours Column Header */}
                        <div className="p-4 bg-gray-50/50 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-700"></div>
                        
                        {/* Day Headers */}
                        {weekDates.map(date => (
                            <div key={date.toString()} className={`p-6 text-center border-b border-gray-100 dark:border-gray-700 ${isToday(date) ? 'bg-[var(--color-primary)]/5' : ''}`}>
                                <div className={`text-[10px] font-black uppercase tracking-[0.2em] mb-2 ${isToday(date) ? 'text-[var(--color-primary)]' : 'text-gray-400'}`}>
                                    {date.toLocaleDateString('default', { weekday: 'short' })}
                                </div>
                                <div className={`text-2xl font-black tracking-tighter ${isToday(date) ? 'text-[var(--color-primary)]' : 'text-gray-900 dark:text-white'}`}>
                                    {date.getDate()}
                                </div>
                            </div>
                        ))}

                        {/* Calendar Grid */}
                        {HOURS.map(hour => (
                            <React.Fragment key={hour}>
                                {/* Hour Label */}
                                <div className="p-4 flex items-center justify-center border-b border-gray-50 dark:border-gray-800 bg-gray-50/30 dark:bg-gray-900/10">
                                    <span className="text-[10px] font-black text-gray-400 uppercase tabular-nums">
                                        {String(hour).padStart(2, '0')}:00
                                    </span>
                                </div>

                                {/* Day Slots */}
                                {weekDates.map(date => {
                                    const status = getSlotStatus(date, hour);
                                    return (
                                        <div 
                                            key={`${date}-${hour}`} 
                                            className={`p-2 border-b border-gray-50 dark:border-gray-800 min-h-[80px] relative transition-colors ${
                                                status === 'closed' ? 'bg-gray-50/50 dark:bg-gray-900/20 grayscale' : 'hover:bg-gray-50 dark:hover:bg-gray-700/30'
                                            }`}
                                        >
                                            {typeof status === 'object' && status.type === 'booked' && (
                                                <div className="h-full w-full bg-[var(--color-primary)] text-white p-3 rounded-2xl shadow-lg animate-in zoom-in-95 duration-300">
                                                    <div className="text-[10px] font-black uppercase tracking-widest opacity-70 truncate">
                                                        {status.data.user?.name || 'Guest'}
                                                    </div>
                                                    <div className="text-[10px] font-bold mt-1">
                                                        {status.data.status === 'confirmed' ? '✓ Confirmed' : '⏰ Pending'}
                                                    </div>
                                                </div>
                                            )}
                                            {status === 'closed' && (
                                                <div className="absolute inset-0 flex items-center justify-center opacity-10">
                                                    <span className="text-[10px] font-black uppercase tracking-tighter rotate-[-45deg]">Closed</span>
                                                </div>
                                            )}
                                        </div>
                                    );
                                })}
                            </React.Fragment>
                        ))}
                    </div>
                </div>

                {/* Legend */}
                <div className="mt-8 flex flex-wrap gap-6 px-4">
                    <div className="flex items-center space-x-2">
                        <div className="w-4 h-4 rounded-lg bg-[var(--color-primary)] shadow-md"></div>
                        <span className="text-[10px] font-black uppercase tracking-widest text-gray-500">Reserved Slot</span>
                    </div>
                    <div className="flex items-center space-x-2">
                        <div className="w-4 h-4 rounded-lg bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700"></div>
                        <span className="text-[10px] font-black uppercase tracking-widest text-gray-500">Available Hour</span>
                    </div>
                    <div className="flex items-center space-x-2">
                        <div className="w-4 h-4 rounded-lg bg-gray-50 dark:bg-gray-900 opacity-50"></div>
                        <span className="text-[10px] font-black uppercase tracking-widest text-gray-500">Shop Closed</span>
                    </div>
                </div>
            </div>
        </BarberLayout>
    );
}
