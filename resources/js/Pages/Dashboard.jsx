import React, { useState } from 'react';
import ClientLayout from '../Layouts/ClientLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

export default function Dashboard({ upcomingReservations = [] }) {
    const { auth } = usePage().props || {};
    const user = auth?.user;
    const [aiPreference, setAiPreference] = useState('');
    const [aiSuggestion, setAiSuggestion] = useState(null);
    const [isAiLoading, setIsAiLoading] = useState(false);
    const [cancellingId, setCancellingId] = useState(null);

    const handleCancelReservation = (reservationId) => {
        setCancellingId(reservationId);
        router.put(`/reservations/${reservationId}/cancel`, {}, {
            preserveScroll: true,
            onFinish: () => setCancellingId(null),
        });
    };

    const handleAiSuggest = async (e) => {
        e.preventDefault();
        setIsAiLoading(true);
        try {
            const response = await fetch('/ai/suggest', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
                body: JSON.stringify({ preference: aiPreference }),
            });
            const data = await response.json();
            setAiSuggestion(data);
        } catch (error) {
            console.error('AI Suggestion error:', error);
        } finally {
            setIsAiLoading(false);
        }
    };

    return (
        <ClientLayout>
            <Head title="Premium Dashboard" />

            <div className="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                {/* Hero Section */}
                <div className="relative overflow-hidden bg-gray-900 rounded-[3rem] p-8 md:p-16 mb-12 shadow-2xl text-white">
                    <div className="relative z-10 max-w-2xl">
                        <h1 className="text-4xl md:text-6xl font-black tracking-tighter leading-tight mb-6">
                            Welcome back, <span className="text-[var(--color-primary)]">{user?.name}</span>
                        </h1>
                        <p className="text-lg text-gray-400 font-medium mb-10 leading-relaxed">
                            Your next premium grooming experience is just a few clicks away. Keep looking sharp.
                        </p>
                        <div className="flex flex-wrap gap-4">
                            <Link href="/barbers" className="bg-[var(--color-primary)] hover:bg-[#002030] text-white px-10 py-4 rounded-2xl font-black text-sm uppercase tracking-widest transition shadow-xl transform hover:scale-105 active:scale-100">
                                Book Appointment
                            </Link>
                            <Link href="/services" className="bg-white/10 hover:bg-white/20 backdrop-blur-md text-white border border-white/10 px-10 py-4 rounded-2xl font-black text-sm uppercase tracking-widest transition">
                                Explore Services
                            </Link>
                        </div>
                    </div>
                    {/* Abstract Background */}
                    <div className="absolute top-0 right-0 w-1/2 h-full bg-gradient-to-l from-[var(--color-primary)]/20 to-transparent opacity-50 blur-3xl"></div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    {/* Upcoming Appointments */}
                    <div className="lg:col-span-2 space-y-8">
                        <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] p-10 shadow-xl border border-gray-100 dark:border-gray-700">
                            <div className="flex justify-between items-center mb-10">
                                <h2 className="text-2xl font-black tracking-tighter text-gray-900 dark:text-white">Upcoming <span className="text-[var(--color-primary)]">Appointments</span></h2>
                                <Link href="/reservations" className="text-xs font-black text-gray-400 uppercase tracking-widest hover:text-[var(--color-primary)] transition">View All</Link>
                            </div>

                            {upcomingReservations?.length > 0 ? (
                                <div className="space-y-4">
                                    {upcomingReservations.map(res => (
                                        <div key={res.id} className="flex items-center justify-between p-6 bg-gray-50 dark:bg-gray-900/50 rounded-3xl border border-transparent hover:border-[var(--color-primary)]/20 transition group">
                                            <div className="flex items-center space-x-6">
                                                <div className="bg-white dark:bg-gray-800 p-4 rounded-2xl shadow-sm text-center min-w-[70px]">
                                                    <div className="text-[10px] font-black uppercase text-gray-400 tracking-widest">{new Date(res.reservation_date).toLocaleString('default', { month: 'short' })}</div>
                                                    <div className="text-2xl font-black text-gray-900 dark:text-white">{new Date(res.reservation_date).getDate()}</div>
                                                </div>
                                                <div>
                                                    <div className="text-sm font-black text-gray-900 dark:text-white">{res?.barber?.user?.name || 'Barber'}</div>
                                                    <div className="text-xs text-gray-500 font-medium">{res?.start_time?.substring(0, 5) || '--:--'} - {res?.end_time?.substring(0, 5) || '--:--'}</div>
                                                </div>
                                            </div>
                                            <div className="flex items-center space-x-4">
                                                <span className="px-4 py-1.5 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 text-[10px] font-black uppercase tracking-widest rounded-full">
                                                    {res.status}
                                                </span>
                                                <button
                                                    type="button"
                                                    onClick={() => handleCancelReservation(res.id)}
                                                    disabled={cancellingId === res.id}
                                                    className={`opacity-100 md:opacity-0 group-hover:opacity-100 text-xs font-black transition uppercase tracking-widest ${
                                                        cancellingId === res.id
                                                            ? 'text-gray-300 cursor-not-allowed'
                                                            : 'text-gray-400 hover:text-red-500'
                                                    }`}
                                                >
                                                    {cancellingId === res.id ? 'Cancelling...' : 'Cancel'}
                                                </button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <div className="py-16 text-center bg-gray-50 dark:bg-gray-900/30 rounded-3xl border-2 border-dashed border-gray-200 dark:border-gray-700">
                                    <p className="text-gray-400 font-bold uppercase tracking-widest">No appointments scheduled</p>
                                    <Link href="/barbers" className="text-[var(--color-primary)] font-black text-sm uppercase tracking-widest mt-4 inline-block hover:underline">Book Your First Session</Link>
                                </div>
                            )}
                        </div>

                        {/* Light AI Suggestion Section */}
                        <div className="bg-gradient-to-br from-indigo-900 to-purple-900 rounded-[2.5rem] p-10 shadow-2xl text-white relative overflow-hidden">
                            <div className="relative z-10">
                                <div className="flex items-center space-x-3 mb-6">
                                    <span className="bg-white/20 p-2 rounded-lg text-xl">✨</span>
                                    <h2 className="text-2xl font-black tracking-tighter">AI Style <span className="text-purple-300">Consultant</span></h2>
                                </div>
                                <p className="text-purple-100/70 font-medium mb-8 text-sm leading-relaxed">
                                    Not sure what to get? Describe the look or feeling you want, and our AI will suggest the perfect service.
                                </p>
                                
                                <form onSubmit={handleAiSuggest} className="flex gap-3 mb-8">
                                    <input 
                                        type="text" 
                                        placeholder="e.g. 'I want a clean fade for a wedding'" 
                                        className="flex-grow bg-white/10 border-none rounded-2xl px-6 py-4 text-sm focus:ring-2 focus:ring-purple-400 placeholder-white/30"
                                        value={aiPreference}
                                        onChange={(e) => setAiPreference(e.target.value)}
                                    />
                                    <button 
                                        type="submit"
                                        disabled={isAiLoading || !aiPreference}
                                        className="bg-white text-indigo-900 px-8 py-4 rounded-2xl font-black text-sm uppercase tracking-widest hover:bg-purple-100 transition shadow-lg active:scale-95 disabled:opacity-50"
                                    >
                                        {isAiLoading ? '...' : 'Suggest'}
                                    </button>
                                </form>

                                {aiSuggestion && (
                                    <div className="bg-white/10 backdrop-blur-md rounded-3xl p-6 border border-white/10 animate-in fade-in slide-in-from-bottom-4 duration-500">
                                        <div className="flex justify-between items-start mb-4">
                                            <div className="text-xs font-black uppercase tracking-[0.2em] text-purple-300">Recommendation</div>
                                            <div className="text-xl font-black">${aiSuggestion.suggestion.price}</div>
                                        </div>
                                        <h4 className="text-xl font-black tracking-tight mb-2">{aiSuggestion.suggestion.name}</h4>
                                        <p className="text-sm text-purple-100/60 font-medium mb-6 leading-relaxed">{aiSuggestion.message}</p>
                                        <Link href="/barbers" className="text-xs font-black uppercase tracking-widest text-white border-b-2 border-white/30 hover:border-white transition pb-1">Book This Now →</Link>
                                    </div>
                                )}
                            </div>
                            <div className="absolute -bottom-24 -right-24 w-64 h-64 bg-white/10 rounded-full blur-3xl opacity-50"></div>
                        </div>
                    </div>

                    {/* Sidebar Stats / Promo */}
                    <div className="space-y-8">
                        <div className="bg-[var(--color-surface)] dark:bg-gray-800 rounded-[2.5rem] p-10 shadow-xl border border-gray-100 dark:border-gray-700">
                            <h3 className="text-xs font-black text-gray-400 uppercase tracking-widest mb-8">Platform Status</h3>
                            <div className="space-y-6">
                                <div className="flex items-center justify-between">
                                    <span className="text-sm font-bold text-gray-500">Total Visits</span>
                                    <span className="text-sm font-black text-gray-900 dark:text-white">12</span>
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-sm font-bold text-gray-500">Loyalty Points</span>
                                    <span className="text-sm font-black text-[var(--color-primary)]">250 pts</span>
                                </div>
                                <div className="h-2 w-full bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                    <div className="h-full bg-[var(--color-primary)] w-[40%]"></div>
                                </div>
                                <p className="text-[10px] text-gray-400 font-bold uppercase text-center">Next reward at 500 pts</p>
                            </div>
                        </div>

                        <div className="bg-[var(--color-primary)] rounded-[2.5rem] p-10 text-white shadow-xl relative overflow-hidden group cursor-pointer">
                            <div className="relative z-10">
                                <h3 className="text-xl font-black tracking-tight mb-4 group-hover:translate-x-2 transition duration-300">Invite a Friend</h3>
                                <p className="text-sm text-white/70 font-medium mb-6 leading-relaxed">Give 20% off, get $10 credit. Grow our community.</p>
                                <span className="text-xs font-black uppercase tracking-widest bg-white/20 px-4 py-2 rounded-lg">Get Invite Link</span>
                            </div>
                            <div className="absolute bottom-0 right-0 p-4 opacity-20 group-hover:scale-110 transition duration-500">
                                <span className="text-6xl font-black">🎁</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </ClientLayout>
    );
}
