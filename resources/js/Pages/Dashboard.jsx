import React, { useState } from 'react';
import ClientLayout from '../Layouts/ClientLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import axios from 'axios';

const heroImage = 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?auto=format&fit=crop&w=1800&q=85';

function appointmentDate(reservation) {
    if (!reservation?.reservation_date) return { month: '--', day: '--', weekday: '--' };

    const date = new Date(reservation.reservation_date);

    return {
        month: date.toLocaleString('default', { month: 'short' }),
        day: date.getDate(),
        weekday: date.toLocaleString('default', { weekday: 'short' }),
    };
}

function statusClass(status) {
    if (status === 'confirmed') return 'bg-emerald-50 text-emerald-700 border-emerald-100';
    if (status === 'cancelled') return 'bg-red-50 text-red-700 border-red-100';
    if (status === 'completed') return 'bg-blue-50 text-blue-700 border-blue-100';
    return 'bg-amber-50 text-amber-700 border-amber-100';
}

export default function Dashboard({ upcomingReservations = [] }) {
    const { auth } = usePage().props || {};
    const user = auth?.user;
    const [aiPreference, setAiPreference] = useState('');
    const [aiSuggestion, setAiSuggestion] = useState(null);
    const [aiError, setAiError] = useState('');
    const [isAiLoading, setIsAiLoading] = useState(false);
    const [cancellingId, setCancellingId] = useState(null);
    const [emailReminders, setEmailReminders] = useState(user?.notification_preferences?.email_reminders ?? true);
    const [smsReminders, setSmsReminders] = useState(user?.notification_preferences?.sms_reminders ?? false);
    const [phoneNumber, setPhoneNumber] = useState(user?.phone_number || '');
    const aiService = aiSuggestion?.suggestion;
    const nextReservation = upcomingReservations?.[0];

    const handleCancelReservation = (reservationId) => {
        setCancellingId(reservationId);
        router.put(`/reservations/${reservationId}/cancel`, {}, {
            preserveScroll: true,
            onFinish: () => setCancellingId(null),
        });
    };

    const handleAiSuggest = async (event) => {
        event.preventDefault();
        setIsAiLoading(true);
        setAiError('');

        try {
            const { data } = await axios.post('/ai/suggest', {
                preference: aiPreference,
            });

            if (!data?.suggestion) {
                throw new Error(data?.message || 'No matching service was found.');
            }

            setAiSuggestion(data);
        } catch (error) {
            setAiSuggestion(null);
            setAiError(error.response?.data?.message || error.message || 'Unable to load a suggestion.');
        } finally {
            setIsAiLoading(false);
        }
    };

    const handleToggleReminders = () => {
        const newValue = !emailReminders;
        setEmailReminders(newValue);
        router.put('/profile/preferences', { email_reminders: newValue, sms_reminders: smsReminders, phone_number: phoneNumber }, {
            preserveScroll: true,
        });
    };

    const handleToggleSms = () => {
        const newValue = !smsReminders;
        setSmsReminders(newValue);
        router.put('/profile/preferences', { email_reminders: emailReminders, sms_reminders: newValue, phone_number: phoneNumber }, {
            preserveScroll: true,
        });
    };

    const handlePhoneChange = (e) => {
        const newPhone = e.target.value;
        setPhoneNumber(newPhone);
        router.put('/profile/preferences', { email_reminders: emailReminders, sms_reminders: smsReminders, phone_number: newPhone }, {
            preserveScroll: true,
        });
    };

    return (
        <ClientLayout>
            <Head title="BarberFlow Home" />

            <div className="bg-[#f5f7f8] dark:bg-gray-950">
                <section className="relative overflow-hidden bg-gray-950 text-white">
                    <img
                        src={heroImage}
                        alt="Professional barber finishing a haircut"
                        className="absolute inset-0 h-full w-full object-cover opacity-45"
                    />
                    <div className="absolute inset-0 bg-gradient-to-r from-gray-950 via-gray-950/85 to-gray-950/20"></div>
                    <div className="relative mx-auto grid min-h-[520px] max-w-7xl content-end px-4 pb-12 pt-20 sm:px-6 lg:px-8">
                        <div className="max-w-3xl">
                            <div className="mb-5 inline-flex rounded-full border border-white/15 bg-white/10 px-4 py-2 text-[11px] font-black uppercase tracking-widest text-white/80">
                                BarberFlow client home
                            </div>
                            <h1 className="text-4xl font-black tracking-tight sm:text-6xl">
                                Book sharp. Arrive ready. Check in fast.
                            </h1>
                            <p className="mt-5 max-w-2xl text-base font-medium leading-8 text-white/75">
                                Welcome back{user?.name ? `, ${user.name}` : ''}. Find nearby barbers, keep your appointments organized, and use QR check-in when you arrive.
                            </p>
                            <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                                <Link
                                    href="/barbers"
                                    className="inline-flex justify-center rounded-2xl bg-white px-8 py-4 text-sm font-black uppercase tracking-widest text-gray-950 shadow-xl transition hover:bg-gray-100"
                                >
                                    Find a barber
                                </Link>
                                <Link
                                    href="/reservations"
                                    className="inline-flex justify-center rounded-2xl border border-white/20 bg-white/10 px-8 py-4 text-sm font-black uppercase tracking-widest text-white backdrop-blur transition hover:bg-white/15"
                                >
                                    My appointments
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

                <section className="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-3 lg:px-8">
                    <div className="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">Next visit</div>
                        <div className="mt-3 text-2xl font-black text-gray-900 dark:text-white">
                            {nextReservation ? `${appointmentDate(nextReservation).month} ${appointmentDate(nextReservation).day}` : 'Not booked'}
                        </div>
                        <p className="mt-2 text-sm font-medium text-gray-500">
                            {nextReservation ? `${nextReservation?.start_time?.substring(0, 5) || '--:--'} with ${nextReservation?.barber?.user?.name || 'your barber'}` : 'Choose a barber and reserve your first slot.'}
                        </p>
                    </div>
                    <div className="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">QR check-in</div>
                        <div className="mt-3 text-2xl font-black text-gray-900 dark:text-white">Ready on arrival</div>
                        <p className="mt-2 text-sm font-medium text-gray-500">Your reservation page now includes a direct check-in QR and link.</p>
                    </div>
                    <div className="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">Directions</div>
                        <div className="mt-3 text-2xl font-black text-gray-900 dark:text-white">Google Maps</div>
                        <p className="mt-2 text-sm font-medium text-gray-500">Open driving directions from each barber profile or appointment.</p>
                    </div>
                </section>

                <section className="mx-auto grid max-w-7xl gap-8 px-4 pb-12 sm:px-6 lg:grid-cols-[1fr_380px] lg:px-8">
                    <div className="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-8">
                        <div className="mb-6 flex items-center justify-between gap-4">
                            <div>
                                <h2 className="text-2xl font-black tracking-tight text-gray-900 dark:text-white">Upcoming appointments</h2>
                                <p className="mt-1 text-sm font-medium text-gray-500">Manage cancellations, payment, and QR check-in from one place.</p>
                            </div>
                            <Link href="/reservations" className="text-xs font-black uppercase tracking-widest text-[var(--color-primary)] hover:underline">
                                View all
                            </Link>
                        </div>

                        {upcomingReservations?.length > 0 ? (
                            <div className="space-y-3">
                                {upcomingReservations.map((reservation) => {
                                    const date = appointmentDate(reservation);

                                    return (
                                        <div key={reservation.id} className="flex flex-col gap-4 rounded-2xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-950 sm:flex-row sm:items-center sm:justify-between">
                                            <div className="flex items-center gap-4">
                                                <div className="grid h-16 w-16 place-items-center rounded-2xl bg-white text-center shadow-sm dark:bg-gray-900">
                                                    <div>
                                                        <div className="text-[10px] font-black uppercase text-gray-400">{date.month}</div>
                                                        <div className="text-xl font-black text-gray-900 dark:text-white">{date.day}</div>
                                                    </div>
                                                </div>
                                                <div>
                                                    <div className="text-sm font-black text-gray-900 dark:text-white">{reservation?.barber?.user?.name || 'Barber'}</div>
                                                    <div className="mt-1 text-xs font-bold text-gray-500">
                                                        {date.weekday} at {reservation?.start_time?.substring(0, 5) || '--:--'} - {reservation?.end_time?.substring(0, 5) || '--:--'}
                                                    </div>
                                                </div>
                                            </div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className={`rounded-full border px-3 py-1.5 text-[10px] font-black uppercase tracking-widest ${statusClass(reservation.status)}`}>
                                                    {reservation.status}
                                                </span>
                                                <button
                                                    type="button"
                                                    onClick={() => handleCancelReservation(reservation.id)}
                                                    disabled={cancellingId === reservation.id}
                                                    className="rounded-xl border border-red-100 bg-white px-4 py-2 text-[10px] font-black uppercase tracking-widest text-red-600 transition hover:bg-red-50 disabled:opacity-50 dark:border-red-900/40 dark:bg-gray-900"
                                                >
                                                    {cancellingId === reservation.id ? 'Cancelling' : 'Cancel'}
                                                </button>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        ) : (
                            <div className="rounded-2xl border border-dashed border-gray-200 bg-gray-50 p-10 text-center dark:border-gray-800 dark:bg-gray-950">
                                <p className="text-sm font-black uppercase tracking-widest text-gray-400">No appointments scheduled</p>
                                <Link href="/barbers" className="mt-5 inline-flex rounded-2xl bg-[var(--color-primary)] px-6 py-3 text-xs font-black uppercase tracking-widest text-white">
                                    Book your first session
                                </Link>
                            </div>
                        )}
                    </div>

                    <aside className="rounded-2xl border border-gray-100 bg-[#001825] p-6 text-white shadow-sm dark:border-gray-800 sm:p-8">
                        <div className="text-[10px] font-black uppercase tracking-widest text-white/45">Style assistant</div>
                        <h2 className="mt-3 text-2xl font-black tracking-tight">Need help choosing?</h2>
                        <p className="mt-2 text-sm font-medium leading-6 text-white/65">
                            Describe your haircut goal and BarberFlow will suggest a service to start with.
                        </p>

                        <form onSubmit={handleAiSuggest} className="mt-6 space-y-3">
                            <input
                                type="text"
                                placeholder="Clean fade, beard shape, wedding look..."
                                className="w-full rounded-2xl border border-white/10 bg-white/10 px-5 py-4 text-sm font-bold text-white placeholder-white/35 focus:border-white/30 focus:ring-0"
                                value={aiPreference}
                                onChange={(event) => setAiPreference(event.target.value)}
                            />
                            <button
                                type="submit"
                                disabled={isAiLoading || !aiPreference.trim()}
                                className="w-full rounded-2xl bg-white px-5 py-4 text-xs font-black uppercase tracking-widest text-gray-950 transition hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {isAiLoading ? 'Checking' : 'Suggest service'}
                            </button>
                        </form>

                        {aiError && (
                            <div className="mt-5 rounded-2xl border border-red-300/20 bg-red-500/15 p-4 text-sm font-bold text-red-100">
                                {aiError}
                            </div>
                        )}

                        {aiService && (
                            <div className="mt-5 rounded-2xl border border-white/10 bg-white/10 p-5">
                                <div className="text-[10px] font-black uppercase tracking-widest text-white/45">Recommendation</div>
                                <div className="mt-2 flex items-start justify-between gap-3">
                                    <h3 className="text-lg font-black">{aiService.name}</h3>
                                    <span className="text-sm font-black">${aiService.price}</span>
                                </div>
                                <p className="mt-2 text-sm font-medium leading-6 text-white/65">{aiSuggestion.message}</p>
                                <Link href="/barbers" className="mt-4 inline-flex text-xs font-black uppercase tracking-widest text-white underline underline-offset-4">
                                    Choose a barber
                                </Link>
                            </div>
                        )}
                    </aside>
                </section>

                <section className="mx-auto max-w-7xl px-4 pb-12 sm:px-6 lg:px-8">
                    <div className="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-8">
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div>
                                <div className="flex items-center justify-between mb-6">
                                    <div>
                                        <h3 className="text-lg font-black tracking-tight text-gray-900 dark:text-white">Email Reminders</h3>
                                        <p className="mt-1 text-sm font-medium text-gray-500">Receive an email 24 hours and 1 hour before your appointments.</p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={handleToggleReminders}
                                        className={`relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:ring-offset-2 ${emailReminders ? 'bg-[var(--color-primary)]' : 'bg-gray-200 dark:bg-gray-700'}`}
                                    >
                                        <span aria-hidden="true" className={`pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out ${emailReminders ? 'translate-x-5' : 'translate-x-0'}`} />
                                    </button>
                                </div>
                                
                                <div className="flex items-center justify-between">
                                    <div>
                                        <h3 className="text-lg font-black tracking-tight text-gray-900 dark:text-white">SMS Reminders</h3>
                                        <p className="mt-1 text-sm font-medium text-gray-500">Receive text notifications for confirmations and upcoming visits.</p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={handleToggleSms}
                                        className={`relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:ring-offset-2 ${smsReminders ? 'bg-[var(--color-primary)]' : 'bg-gray-200 dark:bg-gray-700'}`}
                                    >
                                        <span aria-hidden="true" className={`pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out ${smsReminders ? 'translate-x-5' : 'translate-x-0'}`} />
                                    </button>
                                </div>
                            </div>
                            
                            <div className="md:border-l md:border-gray-100 dark:md:border-gray-800 md:pl-8">
                                <h3 className="text-lg font-black tracking-tight text-gray-900 dark:text-white mb-4">Contact Phone</h3>
                                <p className="text-sm font-medium text-gray-500 mb-4">Required if you enable SMS reminders. Format: +1234567890</p>
                                <input 
                                    type="tel"
                                    value={phoneNumber}
                                    onBlur={handlePhoneChange}
                                    onChange={(e) => setPhoneNumber(e.target.value)}
                                    placeholder="+1234567890"
                                    className="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm font-bold text-gray-900 focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </ClientLayout>
    );
}
