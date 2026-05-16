import React, { useState } from 'react';
import BarberLayout from '../../Layouts/BarberLayout';
import { Head, useForm, usePage } from '@inertiajs/react';

export default function Schedule({ barber }) {
    const { flash } = usePage().props;
    const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    // Initialize schedule array safely (7 days)
    const initialSchedules = days.map((dayName, index) => {
        const existing = barber?.schedules?.find(s => s.day_of_week === index);
        return {
            day_of_week: index,
            day_name: dayName,
            is_available: existing ? existing.is_available : false,
            start_time: existing?.display_start_time ? existing.display_start_time.substring(0, 5) : '09:00',
            end_time: existing?.display_end_time ? existing.display_end_time.substring(0, 5) : '17:00',
        };
    });

    const { data, setData, put, processing, errors } = useForm({
        schedules: initialSchedules
    });

    const handleToggle = (index) => {
        const newSchedules = [...data.schedules];
        newSchedules[index].is_available = !newSchedules[index].is_available;
        setData('schedules', newSchedules);
    };

    const handleTimeChange = (index, field, value) => {
        const newSchedules = [...data.schedules];
        newSchedules[index][field] = value;
        setData('schedules', newSchedules);
    };

    const [localError, setLocalError] = useState(null);

    const submit = (e) => {
        e.preventDefault();
        setLocalError(null);

        // Client-side validation
        for (const schedule of data.schedules) {
            if (schedule.is_available) {
                if (!schedule.start_time || !schedule.end_time) {
                    setLocalError(`Please provide both start and end times for ${schedule.day_name}.`);
                    return;
                }
                if (schedule.start_time >= schedule.end_time) {
                    setLocalError(`End time must be after start time for ${schedule.day_name}.`);
                    return;
                }
            }
        }

        // Clean payload before sending
        const payload = data.schedules.map(s => ({
            ...s,
            start_time: s.is_available ? s.start_time : '00:00',
            end_time: s.is_available ? s.end_time : '00:00',
        }));

        put('/barber/schedule', {
            transform: () => ({ schedules: payload }),
            preserveScroll: true,
            onSuccess: () => setLocalError(null),
        });
    };

    return (
        <BarberLayout>
            <Head title="My Working Schedule" />
            <div className="py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="mb-10">
                    <h1 className="text-3xl font-black text-gray-900 dark:text-white tracking-tighter">Working <span className="text-[var(--color-primary)]">Schedule</span></h1>
                    <p className="text-gray-500 font-medium mt-2">Manage your weekly availability and working hours.</p>
                </div>

                {flash?.success && (
                    <div className="mb-8 p-5 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-2xl flex items-center space-x-3">
                        <span className="text-green-600 text-lg">✓</span>
                        <span className="text-sm font-bold text-green-700 dark:text-green-400">{flash.success}</span>
                    </div>
                )}
                
                {flash?.error && (
                    <div className="mb-8 p-5 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-2xl flex items-center space-x-3">
                        <span className="text-red-600 text-lg">!</span>
                        <span className="text-sm font-bold text-red-700 dark:text-red-400">{flash.error}</span>
                    </div>
                )}

                {localError && (
                    <div className="mb-8 p-5 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-2xl flex items-center space-x-3">
                        <span className="text-red-600 text-lg">!</span>
                        <span className="text-sm font-bold text-red-700 dark:text-red-400">{localError}</span>
                    </div>
                )}

                <form onSubmit={submit} className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div className="divide-y divide-gray-100 dark:divide-gray-800">
                        {data.schedules.map((schedule, index) => (
                            <div key={index} className="flex flex-col md:flex-row md:items-center justify-between p-6 md:p-8 hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition">
                                
                                {/* Left Side: Day & Toggle */}
                                <div className="flex items-center space-x-6 mb-4 md:mb-0 w-full md:w-1/3">
                                    <label className="relative inline-flex items-center cursor-pointer">
                                        <input 
                                            type="checkbox" 
                                            className="sr-only peer" 
                                            checked={schedule.is_available}
                                            onChange={() => handleToggle(index)}
                                        />
                                        <div className="w-14 h-7 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-[var(--color-primary)]/20 dark:peer-focus:ring-[var(--color-primary)]/30 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all dark:border-gray-600 peer-checked:bg-[var(--color-primary)]"></div>
                                    </label>
                                    
                                    <div>
                                        <h3 className={`text-lg font-black tracking-tight transition-colors ${schedule.is_available ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500'}`}>
                                            {schedule.day_name}
                                        </h3>
                                        <p className={`text-[10px] font-black uppercase tracking-widest mt-0.5 ${schedule.is_available ? 'text-[var(--color-primary)]' : 'text-gray-400 dark:text-gray-600'}`}>
                                            {schedule.is_available ? 'Available' : 'Closed'}
                                        </p>
                                    </div>
                                </div>

                                {/* Right Side: Time Inputs */}
                                <div className="flex-1 flex flex-col md:flex-row items-start md:items-center justify-end space-y-4 md:space-y-0 md:space-x-4">
                                    {schedule.is_available ? (
                                        <div className="flex items-center space-x-3 w-full md:w-auto">
                                            <div className="flex flex-col">
                                                <input 
                                                    type="time" 
                                                    value={schedule.start_time}
                                                    onChange={(e) => handleTimeChange(index, 'start_time', e.target.value)}
                                                    className="bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white text-sm font-bold rounded-xl focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)] block w-full p-3 transition"
                                                    required
                                                />
                                            </div>
                                            <span className="text-gray-400 font-bold">—</span>
                                            <div className="flex flex-col">
                                                <input 
                                                    type="time" 
                                                    value={schedule.end_time}
                                                    onChange={(e) => handleTimeChange(index, 'end_time', e.target.value)}
                                                    className="bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white text-sm font-bold rounded-xl focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)] block w-full p-3 transition"
                                                    required
                                                />
                                            </div>
                                        </div>
                                    ) : (
                                        <div className="w-full md:w-auto bg-gray-50 dark:bg-gray-900/50 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl p-3 flex justify-center items-center">
                                            <span className="text-xs font-bold text-gray-400 uppercase tracking-widest italic">Not taking appointments</span>
                                        </div>
                                    )}
                                </div>

                                {/* Validation Errors for this specific day */}
                                {(errors[`schedules.${index}.start_time`] || errors[`schedules.${index}.end_time`]) && (
                                    <div className="w-full mt-2 text-xs text-red-500 font-bold text-right">
                                        {errors[`schedules.${index}.start_time`] || errors[`schedules.${index}.end_time`]}
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>

                    <div className="p-8 bg-gray-50 dark:bg-gray-900/50 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                        <button
                            type="submit"
                            disabled={processing}
                            className={`px-10 py-4 rounded-2xl font-black text-sm uppercase tracking-widest shadow-xl transition-all transform hover:scale-[1.02] active:scale-100 ${
                                processing ? 'bg-gray-400 text-gray-200 cursor-not-allowed' : 'bg-[var(--color-primary)] text-white hover:bg-[#002030] hover:shadow-2xl'
                            }`}
                        >
                            {processing ? 'Saving...' : 'Save Schedule'}
                        </button>
                    </div>
                </form>
            </div>
        </BarberLayout>
    );
}
