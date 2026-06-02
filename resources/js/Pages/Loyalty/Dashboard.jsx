import React, { useState } from 'react';
import { Head, useForm, usePage, Link } from '@inertiajs/react';

const TIER_COLORS = {
    bronze:   { bg: 'from-amber-900 to-amber-700',   badge: 'bg-amber-800 text-amber-100',   ring: 'ring-amber-600',   icon: '🥉' },
    silver:   { bg: 'from-slate-600 to-slate-400',   badge: 'bg-slate-600 text-slate-100',   ring: 'ring-slate-400',   icon: '🥈' },
    gold:     { bg: 'from-yellow-600 to-yellow-400', badge: 'bg-yellow-600 text-yellow-100', ring: 'ring-yellow-400', icon: '🥇' },
    platinum: { bg: 'from-cyan-700 to-cyan-400',     badge: 'bg-cyan-700 text-cyan-100',     ring: 'ring-cyan-400',   icon: '💎' },
};

const TX_ICONS = { earn: '⬆️', redeem: '🎁', expire: '⏰', adjust: '⚙️', refund: '↩️' };
const TX_COLORS = {
    earn:   'text-emerald-400',
    redeem: 'text-blue-400',
    expire: 'text-red-400',
    adjust: 'text-purple-400',
    refund: 'text-yellow-400',
};

function Flash({ flash }) {
    if (!flash?.success && !flash?.error) return null;
    return (
        <div className={`mb-6 px-4 py-3 rounded-xl text-sm font-medium ${flash.success ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-red-500/20 text-red-300 border border-red-500/30'}`}>
            {flash.success || flash.error}
        </div>
    );
}

export default function LoyaltyDashboard({ summary, recentTransactions, pointValue, minRedeem, tiers }) {
    const { flash } = usePage().props;
    const tier = summary.tier || 'bronze';
    const colors = TIER_COLORS[tier] || TIER_COLORS.bronze;

    const [showRedeem, setShowRedeem] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        points: minRedeem,
        reservation_id: '',
    });

    const discount = ((data.points || 0) * pointValue).toFixed(2);

    function handleRedeem(e) {
        e.preventDefault();
        post(route('loyalty.redeem'), {
            onSuccess: () => { reset(); setShowRedeem(false); },
        });
    }

    const tierOrder = Object.keys(tiers || { bronze: 0, silver: 500, gold: 1500, platinum: 5000 });
    const nextTier = tierOrder[tierOrder.indexOf(tier) + 1];

    return (
        <div className="min-h-screen bg-gray-950 text-white">
            <Head title="Loyalty Rewards" />

            {/* ── Header ── */}
            <div className={`bg-gradient-to-br ${colors.bg} px-6 py-10 shadow-2xl`}>
                <div className="max-w-4xl mx-auto">
                    <p className="text-xs uppercase tracking-widest text-white/60 mb-1">BarberFlow Rewards</p>
                    <h1 className="text-3xl font-bold mb-1">Your Loyalty Points</h1>
                    <p className="text-white/70 text-sm">Earn points every visit. Redeem for discounts.</p>
                </div>
            </div>

            <div className="max-w-4xl mx-auto px-4 py-8 space-y-6">
                <Flash flash={flash} />

                {/* ── Stats Grid ── */}
                <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                    {[
                        { label: 'Available Points', value: summary.points?.toLocaleString(), highlight: true },
                        { label: 'Total Earned', value: summary.total_earned?.toLocaleString() },
                        { label: 'Redeemed', value: summary.total_redeemed?.toLocaleString() },
                        { label: 'Expired', value: summary.total_expired?.toLocaleString() },
                    ].map(({ label, value, highlight }) => (
                        <div key={label} className={`rounded-2xl p-4 border ${highlight ? `bg-gradient-to-br ${colors.bg} border-white/20` : 'bg-gray-900 border-gray-800'}`}>
                            <p className="text-xs text-white/60 mb-1">{label}</p>
                            <p className={`text-2xl font-bold ${highlight ? 'text-white' : 'text-gray-200'}`}>{value ?? 0}</p>
                        </div>
                    ))}
                </div>

                {/* ── Tier Card ── */}
                <div className={`rounded-2xl p-6 bg-gray-900 border border-gray-800`}>
                    <div className="flex items-center justify-between mb-4">
                        <div className="flex items-center gap-3">
                            <span className="text-3xl">{colors.icon}</span>
                            <div>
                                <p className="text-xs text-gray-500 uppercase tracking-widest">Current Tier</p>
                                <p className="text-lg font-bold capitalize">{summary.tier_label || tier}</p>
                            </div>
                        </div>
                        <span className={`px-3 py-1 rounded-full text-xs font-semibold ${colors.badge}`}>
                            {summary.points?.toLocaleString()} pts
                        </span>
                    </div>

                    {/* Progress to next tier */}
                    {nextTier && summary.points_to_next != null && (
                        <div>
                            <div className="flex justify-between text-xs text-gray-500 mb-1">
                                <span className="capitalize">{tier}</span>
                                <span className="capitalize">{nextTier} — {summary.points_to_next?.toLocaleString()} pts away</span>
                            </div>
                            <div className="w-full bg-gray-800 rounded-full h-2">
                                <div
                                    className={`h-2 rounded-full bg-gradient-to-r ${colors.bg} transition-all duration-700`}
                                    style={{ width: `${Math.min(100, summary.tier_progress ?? 0)}%` }}
                                />
                            </div>
                            <p className="text-xs text-gray-500 mt-1">{summary.tier_progress ?? 0}% to {nextTier}</p>
                        </div>
                    )}
                    {!nextTier && (
                        <p className="text-xs text-cyan-400 font-semibold mt-2">💎 You're at the highest tier — Platinum!</p>
                    )}
                </div>

                {/* ── Redeem CTA ── */}
                {summary.points >= minRedeem && (
                    <div className="rounded-2xl bg-gray-900 border border-gray-800 p-6">
                        <div className="flex items-center justify-between mb-4">
                            <div>
                                <h2 className="text-lg font-bold">Redeem Points</h2>
                                <p className="text-sm text-gray-400">1 point = {pointValue} MAD discount. Min {minRedeem} pts.</p>
                            </div>
                            <button
                                onClick={() => setShowRedeem(v => !v)}
                                className="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 rounded-xl text-sm font-semibold transition"
                            >
                                {showRedeem ? 'Cancel' : 'Redeem Now'}
                            </button>
                        </div>

                        {showRedeem && (
                            <form onSubmit={handleRedeem} className="space-y-4 pt-4 border-t border-gray-800">
                                <div>
                                    <label className="block text-xs text-gray-400 mb-1">Points to Redeem (min {minRedeem})</label>
                                    <input
                                        type="number"
                                        min={minRedeem}
                                        max={summary.points}
                                        value={data.points}
                                        onChange={e => setData('points', parseInt(e.target.value) || minRedeem)}
                                        className="w-full bg-gray-800 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                    />
                                    {errors.points && <p className="text-red-400 text-xs mt-1">{errors.points}</p>}
                                    <p className="text-xs text-indigo-400 mt-1">≈ {discount} MAD discount</p>
                                </div>
                                <div>
                                    <label className="block text-xs text-gray-400 mb-1">Reservation ID</label>
                                    <input
                                        type="number"
                                        value={data.reservation_id}
                                        onChange={e => setData('reservation_id', e.target.value)}
                                        placeholder="Enter your reservation ID"
                                        className="w-full bg-gray-800 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                    />
                                    {errors.reservation_id && <p className="text-red-400 text-xs mt-1">{errors.reservation_id}</p>}
                                </div>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full py-2 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 rounded-xl text-sm font-semibold transition"
                                >
                                    {processing ? 'Processing…' : `Redeem ${data.points} pts for ${discount} MAD off`}
                                </button>
                            </form>
                        )}
                    </div>
                )}

                {/* ── Recent Transactions ── */}
                <div className="rounded-2xl bg-gray-900 border border-gray-800 p-6">
                    <div className="flex items-center justify-between mb-4">
                        <h2 className="text-lg font-bold">Recent Activity</h2>
                        <Link href={route('loyalty.history')} className="text-xs text-indigo-400 hover:text-indigo-300 transition">
                            View all →
                        </Link>
                    </div>

                    {recentTransactions?.data?.length > 0 ? (
                        <div className="space-y-3">
                            {recentTransactions.data.map(tx => (
                                <div key={tx.id} className="flex items-center justify-between py-2 border-b border-gray-800 last:border-0">
                                    <div className="flex items-center gap-3">
                                        <span className="text-xl">{TX_ICONS[tx.type] || '•'}</span>
                                        <div>
                                            <p className="text-sm text-gray-200">{tx.description || tx.type}</p>
                                            <p className="text-xs text-gray-500">{new Date(tx.created_at).toLocaleDateString()}</p>
                                        </div>
                                    </div>
                                    <div className="text-right">
                                        <p className={`text-sm font-bold ${TX_COLORS[tx.type] || 'text-gray-300'}`}>
                                            {tx.points > 0 ? '+' : ''}{tx.points} pts
                                        </p>
                                        <p className="text-xs text-gray-500">Bal: {tx.balance_after}</p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <p className="text-gray-500 text-sm text-center py-8">No transactions yet. Complete a booking to start earning!</p>
                    )}
                </div>

                {/* ── Tier Roadmap ── */}
                <div className="rounded-2xl bg-gray-900 border border-gray-800 p-6">
                    <h2 className="text-lg font-bold mb-4">Tier Roadmap</h2>
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
                        {Object.entries(tiers || { bronze: 0, silver: 500, gold: 1500, platinum: 5000 }).map(([name, pts]) => {
                            const tc = TIER_COLORS[name] || TIER_COLORS.bronze;
                            const active = name === tier;
                            return (
                                <div key={name} className={`rounded-xl p-4 border text-center transition ${active ? `bg-gradient-to-br ${tc.bg} border-white/20 ring-2 ${tc.ring}` : 'bg-gray-800 border-gray-700'}`}>
                                    <div className="text-2xl mb-1">{tc.icon}</div>
                                    <p className="font-bold capitalize text-sm">{name}</p>
                                    <p className="text-xs text-white/60">{pts.toLocaleString()} pts lifetime</p>
                                    {active && <p className="text-xs text-white font-semibold mt-1">← You are here</p>}
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </div>
    );
}
