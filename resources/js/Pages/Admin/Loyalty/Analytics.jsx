import React from 'react';
import { Head, Link } from '@inertiajs/react';

const TIER_COLORS = {
    bronze:   'bg-amber-800/30 text-amber-300',
    silver:   'bg-slate-700/30 text-slate-300',
    gold:     'bg-yellow-700/30 text-yellow-300',
    platinum: 'bg-cyan-700/30 text-cyan-300',
};
const TIER_ICONS = { bronze: '🥉', silver: '🥈', gold: '🥇', platinum: '💎' };

function StatCard({ label, value, sub, color = 'text-white' }) {
    return (
        <div className="bg-gray-900 border border-gray-800 rounded-2xl p-5">
            <p className="text-xs text-gray-500 uppercase tracking-widest mb-2">{label}</p>
            <p className={`text-3xl font-bold ${color}`}>{value}</p>
            {sub && <p className="text-xs text-gray-600 mt-1">{sub}</p>}
        </div>
    );
}

function Bar({ value, max, color = 'bg-indigo-600' }) {
    const pct = max > 0 ? Math.min(100, (value / max) * 100) : 0;
    return (
        <div className="w-full bg-gray-800 rounded-full h-2 overflow-hidden">
            <div className={`h-2 rounded-full ${color} transition-all duration-700`} style={{ width: `${pct}%` }} />
        </div>
    );
}

export default function AdminLoyaltyAnalytics({ analytics }) {
    const {
        total_points_issued = 0,
        total_points_redeemed = 0,
        total_points_expired = 0,
        active_members = 0,
        tier_distribution = {},
        top_earners = [],
        expiring_soon = [],
        redemption_rate = 0,
    } = analytics ?? {};

    const outstanding = total_points_issued - total_points_redeemed - total_points_expired;
    const maxEarner = top_earners.length ? Math.max(...top_earners.map(u => u.total_earned || 0)) : 1;
    const maxExpiring = expiring_soon.length ? Math.max(...expiring_soon.map(r => r.points_expiring || 0)) : 1;

    return (
        <div className="min-h-screen bg-gray-950 text-white">
            <Head title="Admin — Loyalty Analytics" />

            {/* ── Header ── */}
            <div className="bg-gradient-to-r from-indigo-950 to-purple-950 border-b border-gray-800 px-6 py-8">
                <div className="max-w-6xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <p className="text-xs text-indigo-400 uppercase tracking-widest mb-1">Admin Panel</p>
                        <h1 className="text-2xl font-bold">Loyalty Analytics</h1>
                        <p className="text-gray-400 text-sm mt-1">Programme health, engagement and tier distribution.</p>
                    </div>
                    <Link
                        href={route('admin.loyalty.index')}
                        className="px-4 py-2 bg-gray-800 hover:bg-gray-700 rounded-xl text-sm font-semibold transition whitespace-nowrap"
                    >
                        ← Client List
                    </Link>
                </div>
            </div>

            <div className="max-w-6xl mx-auto px-4 py-8 space-y-8">

                {/* ── KPI Row ── */}
                <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <StatCard label="Points Issued" value={total_points_issued.toLocaleString()} color="text-emerald-400" />
                    <StatCard label="Points Redeemed" value={total_points_redeemed.toLocaleString()} color="text-blue-400" />
                    <StatCard label="Points Expired" value={total_points_expired.toLocaleString()} color="text-red-400" />
                    <StatCard label="Active Members" value={active_members.toLocaleString()} sub="members with balance > 0" color="text-purple-400" />
                </div>

                {/* ── Redemption Rate + Outstanding ── */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div className="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                        <p className="text-xs text-gray-500 uppercase tracking-widest mb-3">Redemption Rate</p>
                        <div className="flex items-end gap-3 mb-3">
                            <p className="text-4xl font-bold text-yellow-400">{redemption_rate}%</p>
                            <p className="text-sm text-gray-500 mb-1">of issued points redeemed</p>
                        </div>
                        <Bar value={redemption_rate} max={100} color="bg-yellow-500" />
                        <p className="text-xs text-gray-600 mt-2">Higher is better — indicates programme engagement.</p>
                    </div>
                    <div className="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                        <p className="text-xs text-gray-500 uppercase tracking-widest mb-3">Outstanding Points</p>
                        <p className="text-4xl font-bold text-indigo-400">{Math.max(0, outstanding).toLocaleString()}</p>
                        <p className="text-sm text-gray-500 mt-1">Points currently held by clients (liability)</p>
                        <div className="mt-3 space-y-1 text-xs text-gray-600">
                            <div className="flex justify-between"><span>Issued</span><span className="text-emerald-400">{total_points_issued.toLocaleString()}</span></div>
                            <div className="flex justify-between"><span>Redeemed</span><span className="text-blue-400">− {total_points_redeemed.toLocaleString()}</span></div>
                            <div className="flex justify-between"><span>Expired</span><span className="text-red-400">− {total_points_expired.toLocaleString()}</span></div>
                            <div className="flex justify-between border-t border-gray-800 pt-1 text-white font-semibold"><span>Outstanding</span><span>{Math.max(0, outstanding).toLocaleString()}</span></div>
                        </div>
                    </div>
                </div>

                {/* ── Tier Distribution ── */}
                <div className="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                    <h2 className="font-bold mb-4">Tier Distribution</h2>
                    {Object.keys(tier_distribution).length === 0 ? (
                        <p className="text-gray-600 text-sm">No tier data yet.</p>
                    ) : (
                        <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                            {['bronze', 'silver', 'gold', 'platinum'].map(tier => {
                                const count = tier_distribution[tier] || 0;
                                const total = Object.values(tier_distribution).reduce((a, b) => a + b, 0) || 1;
                                return (
                                    <div key={tier} className={`rounded-xl p-4 text-center ${TIER_COLORS[tier] || ''} border border-white/10`}>
                                        <p className="text-2xl mb-1">{TIER_ICONS[tier]}</p>
                                        <p className="font-bold capitalize">{tier}</p>
                                        <p className="text-2xl font-bold mt-1">{count}</p>
                                        <p className="text-xs opacity-70">{((count / total) * 100).toFixed(1)}% of members</p>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>

                {/* ── Top Earners ── */}
                <div className="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                    <h2 className="font-bold mb-4">Top 10 Earners (Lifetime)</h2>
                    {top_earners.length === 0 ? (
                        <p className="text-gray-600 text-sm">No data yet.</p>
                    ) : (
                        <div className="space-y-3">
                            {top_earners.map((lp, i) => (
                                <div key={lp.id} className="flex items-center gap-3">
                                    <span className="text-xs text-gray-600 w-5 text-right">{i + 1}</span>
                                    <div className="flex-1 min-w-0">
                                        <div className="flex items-center justify-between mb-1">
                                            <p className="text-sm font-medium truncate">{lp.user?.name ?? 'Unknown'}</p>
                                            <span className={`ml-2 px-2 py-0.5 rounded-full text-xs ${TIER_COLORS[lp.tier] || ''}`}>
                                                {TIER_ICONS[lp.tier]} {lp.tier}
                                            </span>
                                        </div>
                                        <Bar value={lp.total_earned || 0} max={maxEarner} color="bg-emerald-600" />
                                    </div>
                                    <span className="text-sm font-bold text-emerald-400 w-20 text-right shrink-0">
                                        {(lp.total_earned || 0).toLocaleString()} pts
                                    </span>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                {/* ── Expiring Soon ── */}
                <div className="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                    <h2 className="font-bold mb-1">Points Expiring in 30 Days</h2>
                    <p className="text-xs text-gray-500 mb-4">Clients who may benefit from a reminder notification.</p>
                    {expiring_soon.length === 0 ? (
                        <p className="text-gray-600 text-sm">No points expiring in the next 30 days. 🎉</p>
                    ) : (
                        <div className="space-y-3">
                            {expiring_soon.map((row, i) => (
                                <div key={i} className="flex items-center gap-3">
                                    <div className="flex-1 min-w-0">
                                        <div className="flex items-center justify-between mb-1">
                                            <p className="text-sm font-medium truncate">{row.user?.name ?? `User #${row.user_id}`}</p>
                                            <span className="text-xs text-orange-400 ml-2">⏰ expiring</span>
                                        </div>
                                        <Bar value={row.points_expiring || 0} max={maxExpiring} color="bg-orange-600" />
                                    </div>
                                    <span className="text-sm font-bold text-orange-400 w-24 text-right shrink-0">
                                        {(row.points_expiring || 0).toLocaleString()} pts
                                    </span>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
