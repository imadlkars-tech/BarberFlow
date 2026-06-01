import React, { useState } from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, useForm, router } from '@inertiajs/react';

export default function SelectSlot({ barber, availableDates = [] }) {
    const [selectedDate, setSelectedDate] = useState(availableDates?.[0]?.date || null);
    const [selectedSlot, setSelectedSlot] = useState(null);
    const [isRevalidating, setIsRevalidating] = useState(false);
    const selectedDateObj = availableDates.find(d => d.date === selectedDate);
    const selectedDateSlots = selectedDateObj?.slots || [];
    const selectedTimeSlots = selectedDateObj?.time_slots || selectedDateSlots.map((slot) => ({
        time: slot,
        available: true,
        status: 'available',
        label: 'Available',
    }));

    const { data, setData, post, processing, errors } = useForm({
        barber_id: barber?.id || null,
        reservation_date: availableDates?.[0]?.date || '',
        start_time: '',
        end_time: '',
    });

    const handleSlotSelect = (slot) => {
        const slotValue = typeof slot === 'string' ? slot : slot?.time;

        if (!slotValue || (typeof slot === 'object' && !slot.available)) {
            return;
        }

        setSelectedSlot(slotValue);
        
        const [hours, minutes] = slotValue.split(':').map(Number);
        let endMinutes = minutes + 30;
        let endHours = hours;
        if (endMinutes >= 60) {
            endMinutes -= 60;
            endHours += 1;
        }
        if (endHours >= 24) {
            endHours -= 24;
        }
        const endTime = `${String(endHours).padStart(2, '0')}:${String(endMinutes).padStart(2, '0')}`;

        setData({
            barber_id: barber?.id || null,
            reservation_date: selectedDate,
            start_time: slotValue,
            end_time: endTime
        });
    };

    const submit = (e) => {
        e.preventDefault();
        setIsRevalidating(true);

        // 1. Trigger dynamic real-time slot verification with the server
        router.reload({
            only: ['availableDates'],
            onSuccess: (page) => {
                const freshDates = page.props.availableDates || [];
                const dateObj = freshDates.find(d => d.date === selectedDate);
                const isStillAvailable = dateObj?.slots?.includes(selectedSlot);

                if (isStillAvailable) {
                    // Safe to submit!
                    post('/book', {
                        onFinish: () => setIsRevalidating(false)
                    });
                } else {
                    setIsRevalidating(false);
                    setSelectedSlot(null);
                    alert("This time slot was just booked by someone else! Please select a different slot.");
                }
            },
            onError: () => {
                setIsRevalidating(false);
            }
        });
    };


    return (
        <ClientLayout>
            <Head title={`Book with ${barber?.user?.name || 'Barber'}`} />

            <div className="py-12 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                {/* Step Indicator */}
                <div className="flex items-center justify-center mb-12">
                    <div className="flex items-center space-x-2 sm:space-x-4">
                        <div className="flex items-center justify-center w-8 h-8 rounded-full bg-green-500 text-white text-xs font-bold shrink-0">✓</div>
                        <div className="hidden sm:block text-[10px] font-black text-gray-400 uppercase tracking-widest">Barber</div>
                        <div className="w-8 sm:w-12 h-px bg-gray-200"></div>
                        <div className="flex items-center justify-center w-8 h-8 rounded-full bg-[var(--color-primary)] text-white text-xs font-bold shrink-0">2</div>
                        <div className="hidden sm:block text-[10px] font-black text-gray-900 dark:text-white uppercase tracking-widest">Time</div>
                        <div className="w-8 sm:w-12 h-px bg-gray-200"></div>
                        <div className="flex items-center justify-center w-8 h-8 rounded-full bg-gray-200 text-gray-500 text-xs font-bold shrink-0">3</div>
                        <div className="hidden sm:block text-[10px] font-black text-gray-400 uppercase tracking-widest">Confirm</div>
                    </div>
                </div>

                <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-2xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <div className="md:flex">
                        {/* Barber Info Sidebar */}
                        <div className="md:w-1/3 bg-gray-50 dark:bg-gray-900/40 p-10 border-r border-gray-100 dark:border-gray-700">
                            <div className="flex flex-col items-center text-center">
                                <img 
                                    src={barber?.user?.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(barber?.user?.name || 'Barber')}&size=200&background=002030&color=fff`} 
                                    className="w-40 h-40 rounded-[2rem] shadow-2xl mb-6 ring-4 ring-white dark:ring-gray-800"
                                    alt={barber?.user?.name || 'Barber'}
                                />
                                <h2 className="text-2xl font-black text-gray-900 dark:text-white tracking-tighter">{barber?.user?.name || 'Barber'}</h2>
                                <p className="text-sm font-medium text-gray-500 mt-2 leading-relaxed">
                                    Top-rated barber in the city. Professional service guaranteed.
                                </p>
                                
                                <div className="mt-10 w-full space-y-4">
                                    <div className="bg-white dark:bg-gray-800 p-5 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                                        <p className="text-[10px] text-gray-400 uppercase font-black tracking-[0.2em] mb-2">Your Selection</p>
                                        <div className="flex flex-col items-center">
                                            {selectedSlot ? (
                                                <>
                                                    <span className="text-sm font-black text-[var(--color-primary)]">{selectedDate}</span>
                                                    <span className="text-2xl font-black text-gray-900 dark:text-white mt-1">{selectedSlot}</span>
                                                </>
                                            ) : (
                                                <span className="text-sm font-bold text-gray-300 italic uppercase">No slot chosen</span>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Booking Content */}
                        <div className="md:w-2/3 p-10 lg:p-14">
                            <form onSubmit={submit}>
                                {/* Date Selection */}
                                <div className="mb-10">
                                    <h3 className="text-xs font-black text-gray-400 uppercase tracking-[0.2em] mb-6">1. Select Date</h3>
                                    {availableDates.length > 0 ? (
                                        <div className="flex space-x-4 overflow-x-auto pb-4 scrollbar-hide">
                                            {availableDates.map((dateObj) => {
                                                const [, dateLabel = ''] = dateObj.label.split(',');
                                                const dayNumber = dateLabel.trim().split(' ')[1] || '';

                                                return (
                                                    <button
                                                        key={dateObj.date}
                                                        type="button"
                                                        onClick={() => { setSelectedDate(dateObj.date); setSelectedSlot(null); setData('reservation_date', dateObj.date); }}
                                                        className={`flex-shrink-0 w-24 py-6 rounded-[1.5rem] border-2 transition-all duration-300 transform active:scale-95 ${
                                                            selectedDate === dateObj.date 
                                                            ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white shadow-xl -translate-y-1' 
                                                            : 'border-gray-100 dark:border-gray-700 text-gray-500 bg-white dark:bg-gray-800 hover:border-gray-300'
                                                        }`}
                                                    >
                                                        <div className={`text-[10px] font-black uppercase tracking-widest mb-1 ${selectedDate === dateObj.date ? 'text-white/70' : 'text-gray-400'}`}>
                                                            {dateObj.label.split(',')[0]}
                                                        </div>
                                                        <div className="text-2xl font-black">{dayNumber}</div>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    ) : (
                                        <div className="rounded-2xl border border-amber-100 bg-amber-50 p-6 text-center dark:border-amber-900/30 dark:bg-amber-950/20">
                                            <p className="text-sm font-black text-amber-800 dark:text-amber-300">This barber has no working schedule yet.</p>
                                            <p className="mt-1 text-xs text-amber-600 dark:text-amber-400">Please choose another barber or ask the barber to update their schedule.</p>
                                        </div>
                                    )}
                                </div>

                                 {/* Time Selection */}
                                <div>
                                    <h3 className="text-xs font-black text-gray-400 uppercase tracking-[0.2em] mb-6">2. Select Time</h3>
                                    {selectedTimeSlots.length > 0 ? (
                                        <div className="grid grid-cols-3 sm:grid-cols-4 gap-4">
                                            {selectedTimeSlots.map((slot) => (
                                                <button
                                                    key={slot.time}
                                                    type="button"
                                                    onClick={() => handleSlotSelect(slot)}
                                                    disabled={!slot.available}
                                                    title={slot.label}
                                                    className={`relative py-4 rounded-2xl border-2 transition-all duration-200 transform text-sm font-black ${
                                                        selectedSlot === slot.time 
                                                        ? 'bg-gray-900 text-white border-gray-900 shadow-xl' 
                                                        : slot.available
                                                            ? 'bg-gray-50 dark:bg-gray-900/50 border-transparent text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 active:scale-95'
                                                            : 'bg-red-50 dark:bg-red-950/30 border-red-200 dark:border-red-900/60 text-red-500 dark:text-red-300 cursor-not-allowed opacity-80'
                                                    }`}
                                                >
                                                    <span>{slot.time}</span>
                                                    {!slot.available && (
                                                        <span className="mt-1 block text-[9px] font-black uppercase tracking-widest">
                                                            {slot.status === 'past' ? 'Past' : 'Booked'}
                                                        </span>
                                                    )}
                                                </button>
                                            ))}
                                        </div>
                                    ) : (
                                        <div className="flex flex-col items-center justify-center p-8 bg-amber-50 dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900/30 rounded-2xl">
                                            <span className="text-sm font-black text-amber-800 dark:text-amber-300">No time slots available for this date.</span>
                                            <span className="text-xs text-amber-600 dark:text-amber-400 mt-1">Please select another date above.</span>
                                        </div>
                                    )}
                                </div>

                                {(errors.error || errors.barber_id || errors.reservation_date || errors.start_time || errors.end_time) && (
                                    <div className="mt-8 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 text-xs font-bold rounded-lg uppercase tracking-wider">
                                        {errors.error && <p>Error: {errors.error}</p>}
                                        {errors.barber_id && <p>{errors.barber_id}</p>}
                                        {errors.reservation_date && <p>{errors.reservation_date}</p>}
                                        {errors.start_time && <p>{errors.start_time}</p>}
                                        {errors.end_time && <p>{errors.end_time}</p>}
                                    </div>
                                )}

                                <div className="mt-14">
                                    <button
                                        type="submit"
                                        disabled={!selectedSlot || processing || isRevalidating}
                                        className={`w-full py-5 rounded-[1.5rem] text-white font-black text-sm uppercase tracking-[0.2em] shadow-2xl transition-all duration-300 transform ${
                                            !selectedSlot || processing || isRevalidating
                                            ? 'bg-gray-200 text-gray-400 cursor-not-allowed' 
                                            : 'bg-[var(--color-primary)] hover:bg-[#002030] hover:scale-[1.02] active:scale-100'
                                        }`}
                                    >
                                        {processing || isRevalidating ? (
                                            <span className="flex items-center justify-center">
                                                <svg className="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"></circle>
                                                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                Verifying & Booking...
                                            </span>
                                        ) : 'Complete My Booking'}
                                    </button>
                                    <p className="text-center text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-6">
                                        Confirmation is instant. We look forward to seeing you.
                                    </p>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </ClientLayout>
    );
}
