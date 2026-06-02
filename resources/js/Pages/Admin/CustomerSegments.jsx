import React, { useState } from 'react';
import AdminLayout from '../../Layouts/AdminLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function CustomerSegments({ summary = {}, churnRiskUsers = [] }) {
    const [campaignTarget, setCampaignTarget] = useState(null);
    const [sending, setSending] = useState(false);

    const total = summary.total || 0;
    const getPercent = (val) => total > 0 ? Math.round((val / total) * 100) : 0;

    const segmentMeta = [
        { key: 'vip', label: '💎 VIP Clients', count: summary.vip || 0, color: 'text-purple-500 bg-purple-50 border-purple-100', hoverColor: 'border-l-purple-500', desc: 'Loyalty Gold/Platinum tiers or spend > $200. Highest retention priority.' },
        { key: 'returning', label: '🔄 Returning Clients', count: summary.returning || 0, color: 'text-indigo-500 bg-indigo-50 border-indigo-100', hoverColor: 'border-l-indigo-500', desc: 'Booked 2+ times, active in last 60 days. Mainstay of the business.' },
        { key: 'new', label: '🆕 New Clients', count: summary.new || 0, color: 'text-emerald-500 bg-emerald-50 border-emerald-100', hoverColor: 'border-l-emerald-500', desc: 'Single booking or created account in past 30 days. High nurture potential.' },
        { key: 'at_risk', label: '⚠️ At Risk', count: summary.at_risk || 0, color: 'text-amber-500 bg-amber-50 border-amber-100', hoverColor: 'border-l-amber-500', desc: 'No bookings in 60-120 days. High risk of churn. Needs re-engagement.' },
        { key: 'churned', label: '❌ Churned', count: summary.churned || 0, color: 'text-red-500 bg-red-50 border-red-100', hoverColor: 'border-l-red-500', desc: 'No bookings in >120 days. Win-back campaign or feedback survey recommended.' }
    ];

    const triggerCampaign = (user) => {
        setCampaignTarget(user);
        setSending(true);
        // Simulate marketing campaign launch
        setTimeout(() => {
            setSending(false);
            alert(`Retention promotion email dispatched to ${user.user?.name} (${user.user?.email})!`);
            setCampaignTarget(null);
        }, 1200);
    };

    return (
        <AdminLayout>
            <Head title="Customer Segmentation & RFM Matrix" />

            <div className="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                {/* Header */}
                <div className="mb-12">
                    <h1 className="text-4xl font-black text-gray-900 dark:text-white tracking-tighter">
                        Customer <span className="text-[var(--color-primary)]">Segmentation</span>
                    </h1>
                    <p className="text-gray-500 font-medium mt-2">
                        RFM (Recency, Frequency, Monetary) intelligence framework categorizing clients to tailor retention campaigns.
                    </p>
                </div>

                {/* Dashboard grid */}
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-12 mb-12">
                    {/* Donut Chart Visual & Summary */}
                    <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-10 flex flex-col items-center justify-between">
                        <h3 className="text-lg font-black text-gray-900 dark:text-white tracking-tight mb-6 self-start w-full border-b pb-4 border-gray-50 dark:border-gray-700">
                            📊 RFM Distribution Share
                        </h3>

                        {/* Beautiful Custom SVG Donut Chart */}
                        <div className="relative w-48 h-48 flex items-center justify-center">
                            <svg className="w-full h-full transform -rotate-90" viewBox="0 0 42 42">
                                <circle className="text-gray-100 dark:text-gray-900" cx="21" cy="21" r="15.915" fill="transparent" stroke="currentColor" strokeWidth="6"></circle>
                                
                                {/* VIP ring (e.g. 20%) */}
                                <circle 
                                    className="text-purple-500" 
                                    cx="21" cy="21" r="15.915" 
                                    fill="transparent" 
                                    stroke="currentColor" 
                                    strokeWidth="6" 
                                    strokeDasharray={`${getPercent(summary.vip)} ${100 - getPercent(summary.vip)}`} 
                                    strokeDashoffset="0"
                                ></circle>

                                {/* Returning ring */}
                                <circle 
                                    className="text-indigo-500" 
                                    cx="21" cy="21" r="15.915" 
                                    fill="transparent" 
                                    stroke="currentColor" 
                                    strokeWidth="6" 
                                    strokeDasharray={`${getPercent(summary.returning)} ${100 - getPercent(summary.returning)}`} 
                                    strokeDashoffset={-getPercent(summary.vip)}
                                ></circle>

                                {/* New ring */}
                                <circle 
                                    className="text-emerald-500" 
                                    cx="21" cy="21" r="15.915" 
                                    fill="transparent" 
                                    stroke="currentColor" 
                                    strokeWidth="6" 
                                    strokeDasharray={`${getPercent(summary.new)} ${100 - getPercent(summary.new)}`} 
                                    strokeDashoffset={-(getPercent(summary.vip) + getPercent(summary.returning))}
                                ></circle>

                                {/* At risk ring */}
                                <circle 
                                    className="text-amber-500" 
                                    cx="21" cy="21" r="15.915" 
                                    fill="transparent" 
                                    stroke="currentColor" 
                                    strokeWidth="6" 
                                    strokeDasharray={`${getPercent(summary.at_risk)} ${100 - getPercent(summary.at_risk)}`} 
                                    strokeDashoffset={-(getPercent(summary.vip) + getPercent(summary.returning) + getPercent(summary.new))}
                                ></circle>

                                {/* Churned ring */}
                                <circle 
                                    className="text-red-500" 
                                    cx="21" cy="21" r="15.915" 
                                    fill="transparent" 
                                    stroke="currentColor" 
                                    strokeWidth="6" 
                                    strokeDasharray={`${getPercent(summary.churned)} ${100 - getPercent(summary.churned)}`} 
                                    strokeDashoffset={-(getPercent(summary.vip) + getPercent(summary.returning) + getPercent(summary.new) + getPercent(summary.at_risk))}
                                ></circle>
                            </svg>
                            <div className="absolute flex flex-col items-center justify-center">
                                <span className="text-3xl font-black text-gray-900 dark:text-white leading-none">{total}</span>
                                <span className="text-[8px] font-black text-gray-400 uppercase tracking-widest mt-1">Total Clients</span>
                            </div>
                        </div>

                        <div className="w-full mt-6 grid grid-cols-2 gap-3 text-center">
                            <div className="bg-purple-50 dark:bg-purple-950/20 border border-purple-100 dark:border-purple-900/30 rounded-xl p-2.5">
                                <div className="text-[8px] text-purple-600 dark:text-purple-400 font-black uppercase tracking-widest">VIP Share</div>
                                <div className="text-sm font-black text-purple-900 dark:text-purple-300 mt-1">{getPercent(summary.vip)}%</div>
                            </div>
                            <div className="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900/30 rounded-xl p-2.5">
                                <div className="text-[8px] text-indigo-600 dark:text-indigo-400 font-black uppercase tracking-widest">Active Share</div>
                                <div className="text-sm font-black text-indigo-900 dark:text-indigo-300 mt-1">{getPercent(summary.returning) + getPercent(summary.new)}%</div>
                            </div>
                        </div>
                    </div>

                    {/* Segment breakdown list */}
                    <div className="lg:col-span-2 space-y-4">
                        {segmentMeta.map((item) => (
                            <div key={item.key} className={`bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-l-[8px] ${item.hoverColor} hover:scale-[1.01] transition duration-300`}>
                                <div className="max-w-md">
                                    <div className="flex items-center space-x-3 mb-1">
                                        <h4 className="font-black text-gray-900 dark:text-white text-base tracking-tight">{item.label}</h4>
                                        <span className="text-xs text-gray-400 font-black">({getPercent(item.count)}%)</span>
                                    </div>
                                    <p className="text-xs text-gray-500 font-medium leading-relaxed">{item.desc}</p>
                                </div>
                                <div className="text-right self-end sm:self-center">
                                    <span className="text-3xl font-black text-gray-900 dark:text-white tracking-tight">{item.count}</span>
                                    <span className="text-[8px] font-black text-gray-400 uppercase tracking-widest block mt-0.5">Active Users</span>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                {/* 5. Churn Risk & winback lists */}
                <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-10">
                    <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight mb-8">
                        ⚠️ Clients at Risk of Churn & Win-back Target Lists
                    </h3>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left border-collapse">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-900/50 text-gray-400 text-[10px] font-black uppercase tracking-widest">
                                    <th className="px-6 py-4">Client Info</th>
                                    <th className="px-6 py-4">Current Segment</th>
                                    <th className="px-6 py-4">RFM Matrix Score</th>
                                    <th className="px-6 py-4">Calculated date</th>
                                    <th className="px-6 py-4">Marketing actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {churnRiskUsers.map((crUser) => {
                                    const meta = crUser.user || {};
                                    const isAtRisk = crUser.segment === 'at_risk';
                                    const scoreColor = crUser.rfm_score > 60 ? 'text-purple-600' :
                                                       crUser.rfm_score > 30 ? 'text-amber-600' : 'text-red-600';
                                    return (
                                        <tr key={crUser.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                            <td className="px-6 py-5">
                                                <div className="font-bold text-gray-900 dark:text-white">{meta.name}</div>
                                                <div className="text-[10px] text-gray-400 font-medium mt-0.5">{meta.email}</div>
                                            </td>
                                            <td className="px-6 py-5">
                                                <span className={`px-2.5 py-1 rounded-full text-[9px] font-black uppercase tracking-widest ${
                                                    isAtRisk ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700'
                                                }`}>
                                                    {crUser.segment.replace('_', ' ')}
                                                </span>
                                            </td>
                                            <td className={`px-6 py-5 font-black ${scoreColor}`}>
                                                {crUser.rfm_score} / 100
                                            </td>
                                            <td className="px-6 py-5 text-xs text-gray-500 font-semibold">
                                                {crUser.last_calculated_at ? new Date(crUser.last_calculated_at).toLocaleDateString() : 'N/A'}
                                            </td>
                                            <td className="px-6 py-5">
                                                <button
                                                    onClick={() => triggerCampaign(crUser)}
                                                    disabled={sending && campaignTarget?.id === crUser.id}
                                                    className="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-black text-[9px] uppercase tracking-widest px-3.5 py-2 rounded-xl transition duration-300 disabled:opacity-50"
                                                >
                                                    {sending && campaignTarget?.id === crUser.id ? 'Sending...' : '⚡ Send Win-Back Promo'}
                                                </button>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {churnRiskUsers.length === 0 && (
                                    <tr>
                                        <td colSpan="5" className="px-6 py-10 text-center text-gray-400 font-black uppercase text-xs tracking-widest">
                                            No clients currently classified as at risk or churned. Beautiful!
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
