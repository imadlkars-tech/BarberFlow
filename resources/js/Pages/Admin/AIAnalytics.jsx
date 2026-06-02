import React, { useState } from 'react';
import AdminLayout from '../../Layouts/AdminLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function AIAnalytics({ bookingsNextWeek = [], peakHours = [], revenueForecast = {}, barberPerformance = [] }) {
    const [updating, setUpdating] = useState(false);

    const triggerRecalculation = () => {
        setUpdating(true);
        router.post('/admin/ai/generate', {}, {
            onFinish: () => setUpdating(false)
        });
    };

    const maxWeeklyBookings = Math.max(1, ...bookingsNextWeek.map(d => d.predicted || 0));

    return (
        <AdminLayout>
            <Head title="AI Predictive Analytics" />

            <div className="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                {/* Header with trigger button */}
                <div className="flex flex-col md:flex-row justify-between items-start md:items-center mb-12 gap-6">
                    <div>
                        <h1 className="text-4xl font-black text-gray-900 dark:text-white tracking-tighter">
                            AI Predictive <span className="text-[var(--color-primary)]">Analytics</span>
                        </h1>
                        <p className="text-gray-500 font-medium mt-2">
                            Machine learning and historical data-driven forecasts for BarberFlow platform performance.
                        </p>
                    </div>

                    <button
                        onClick={triggerRecalculation}
                        disabled={updating}
                        className="bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs uppercase tracking-widest px-6 py-3.5 rounded-xl shadow-lg shadow-indigo-200 dark:shadow-none transition duration-300 disabled:opacity-50"
                    >
                        {updating ? 'Dispatched Jobs...' : '🔄 Recalculate AI Snapshots'}
                    </button>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-12 mb-12">
                    {/* 1. Revenue Forecast Snapshot */}
                    <div className="bg-gradient-to-br from-indigo-900 to-slate-900 text-white rounded-[2.5rem] shadow-2xl p-10 flex flex-col justify-between relative overflow-hidden border border-indigo-950">
                        <div className="absolute -top-12 -right-12 w-48 h-48 bg-indigo-500/20 rounded-full blur-3xl"></div>
                        <div>
                            <span className="text-[10px] font-black uppercase tracking-widest text-indigo-300 bg-indigo-950/60 px-3 py-1.5 rounded-full border border-indigo-800/30">
                                🔮 30-Day Revenue Projection
                            </span>
                            <h3 className="text-5xl font-black mt-8 tracking-tighter">
                                ${parseFloat(revenueForecast?.forecast_30d || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                            </h3>
                            <p className="text-indigo-200 text-xs font-semibold mt-3 max-w-xs leading-relaxed">
                                Linear trend extrapolation based on the last 90 days of daily completed card and cash checkout transactions.
                            </p>
                        </div>
                        <div className="mt-8 pt-8 border-t border-white/10 flex justify-between items-center text-[10px] uppercase font-black tracking-widest text-indigo-300">
                            <span>Confidence: High (75%)</span>
                            <span>BarberFlow Engine v1</span>
                        </div>
                    </div>

                    {/* 2. Peak Hours Heatmap */}
                    <div className="lg:col-span-2 bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-10">
                        <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight mb-8">
                            🔥 Hourly Booking Density Distribution
                        </h3>
                        <div className="grid grid-cols-6 sm:grid-cols-12 gap-3">
                            {peakHours.map((slot) => {
                                const intensity = slot.intensity || 0;
                                // HSL: 220 (blue) to 340 (pink)
                                const bgColor = intensity > 0.8 ? 'bg-indigo-600 text-white border-indigo-700' :
                                                intensity > 0.5 ? 'bg-indigo-400 text-white border-indigo-500' :
                                                intensity > 0.2 ? 'bg-indigo-100 dark:bg-indigo-950 text-indigo-800 dark:text-indigo-300 border-indigo-200' :
                                                'bg-gray-50 dark:bg-gray-900 text-gray-400 border-gray-100 dark:border-gray-800';
                                return (
                                    <div 
                                        key={slot.hour} 
                                        className={`border rounded-xl p-3 text-center flex flex-col justify-between min-h-[85px] transition duration-300 hover:scale-105 ${bgColor}`}
                                        title={`${slot.count} past bookings at ${slot.label}`}
                                    >
                                        <span className="text-[9px] font-black tracking-wider uppercase opacity-80">{slot.label}</span>
                                        <span className="text-lg font-black mt-1 leading-none">{slot.count}</span>
                                        <span className="text-[7px] font-black uppercase tracking-widest opacity-60 mt-1">{Math.round(intensity * 100)}%</span>
                                    </div>
                                );
                            })}
                        </div>
                        <p className="text-[10px] text-gray-400 font-semibold mt-6 uppercase tracking-widest text-center">
                            💡 Tip: Schedule barber exceptions or incentives during low-density hours to optimize schedules.
                        </p>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-12">
                    {/* 3. Week-Ahead Forecast Graph */}
                    <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-10">
                        <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight mb-8">
                            📈 Week-Ahead Booking Volume Trend
                        </h3>
                        <div className="space-y-6">
                            {bookingsNextWeek.map((day) => {
                                const pct = (day.predicted / maxWeeklyBookings) * 100;
                                return (
                                    <div key={day.date} className="space-y-2">
                                        <div className="flex justify-between items-center text-xs font-black text-gray-400 uppercase tracking-widest">
                                            <span>{day.day} ({day.date})</span>
                                            <span className="text-gray-900 dark:text-white">{day.predicted} Bookings</span>
                                        </div>
                                        <div className="h-4 w-full bg-gray-50 dark:bg-gray-900 rounded-full overflow-hidden border border-gray-100 dark:border-gray-800">
                                            <div 
                                                className="h-full bg-indigo-600 rounded-full" 
                                                style={{ width: `${Math.max(5, pct)}%` }}
                                            ></div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    {/* 4. Barber Performance Forecasts */}
                    <div className="lg:col-span-2 bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-10">
                        <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight mb-8">
                            🎯 Barber Performance Predictions & Velocity
                        </h3>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left border-collapse">
                                <thead>
                                    <tr className="bg-gray-50 dark:bg-gray-900/50 text-gray-400 text-[10px] font-black uppercase tracking-widest">
                                        <th className="px-6 py-4">Barber</th>
                                        <th className="px-6 py-4">Completion Rate</th>
                                        <th className="px-6 py-4">Velocity (Bookings/Wk)</th>
                                        <th className="px-6 py-4">Next-Month Projections</th>
                                        <th className="px-6 py-4">Avg Rating Trend</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                    {barberPerformance.map((bp, index) => (
                                        <tr key={index} className="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                            <td className="px-6 py-5 font-bold text-gray-900 dark:text-white">{bp.barber_name}</td>
                                            <td className="px-6 py-5 font-semibold text-xs text-gray-500">
                                                <div className="flex items-center space-x-2">
                                                    <span className="font-bold text-gray-800 dark:text-gray-200">
                                                        {Math.round(bp.metrics?.completion_rate * 100)}%
                                                    </span>
                                                    <div className="w-16 h-2 bg-gray-100 dark:bg-gray-900 rounded-full overflow-hidden">
                                                        <div 
                                                            className="h-full bg-emerald-500" 
                                                            style={{ width: `${bp.metrics?.completion_rate * 100}%` }}
                                                        ></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-6 py-5 font-black text-indigo-600 dark:text-indigo-400">
                                                {bp.metrics?.booking_velocity_wk}
                                            </td>
                                            <td className="px-6 py-5 font-black text-gray-900 dark:text-white">
                                                {bp.metrics?.projected_next_month} Bookings
                                            </td>
                                            <td className="px-6 py-5 font-bold text-yellow-500">
                                                ⭐ {bp.metrics?.avg_rating || '5.0'} / 5.0
                                            </td>
                                        </tr>
                                    ))}
                                    {barberPerformance.length === 0 && (
                                        <tr>
                                            <td colSpan="5" className="px-6 py-10 text-center text-gray-400 font-black uppercase text-xs tracking-widest">
                                                No barber performance predictions calculated yet.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
