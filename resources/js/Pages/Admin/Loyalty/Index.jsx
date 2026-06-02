import React, { useState } from 'react';
import { Head, useForm, usePage, router } from '@inertiajs/react';

const TIER_COLORS = {
    bronze:   'bg-amber-800/30 text-amber-300 border-amber-700',
    silver:   'bg-slate-700/30 text-slate-300 border-slate-600',
    gold:     'bg-yellow-700/30 text-yellow-300 border-yellow-600',
    platinum: 'bg-cyan-700/30 text-cyan-300 border-cyan-600',
};
const TIER_ICONS = { bronze: '🥉', silver: '🥈', gold: '🥇', platinum: '💎' };

function Flash({ flash }) {
    if (!flash?.success && !flash?.error) return null;
    return (
        <div className={`mb-6 px-4 py-3 rounded-xl text-sm font-medium ${flash.success ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-red-500/20 text-red-300 border border-red-500/30'}`}>
            {flash.success || flash.error}
        </div>
    );
}

function AdjustModal({ target, onClose }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        user_id: target.user_id,
        points: '',
        reason: '',
    });

    function submit(e) {
        e.preventDefault();
        post(route('admin.loyalty.adjust'), {
            onSuccess: () => { reset(); onClose(); },
        });
    }

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm px-4">
            <div className="bg-gray-900 border border-gray-700 rounded-2xl p-6 w-full max-w-md shadow-2xl">
                <h3 className="text-lg font-bold mb-1">Adjust Points</h3>
                <p className="text-sm text-gray-400 mb-5">
                    Client: <span className="text-white font-medium">{target.user?.name}</span>
                    {' '}— Current balance: <span className="text-indigo-400 font-bold">{target.points}</span>
                </p>

                <form onSubmit={submit} className="space-y-4">
                    <div>
                        <label className="block text-xs text-gray-400 mb-1">Points (positive to add, negative to deduct)</label>
                        <input
                            type="number"
                            value={data.points}
                            onChange={e => setData('points', e.target.value)}
                            placeholder="e.g. 100 or -50"
                            className="w-full bg-gray-800 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        />
                        {errors.points && <p className="text-red-400 text-xs mt-1">{errors.points}</p>}
                    </div>
                    <div>
                        <label className="block text-xs text-gray-400 mb-1">Reason</label>
                        <input
                            type="text"
                            value={data.reason}
                            onChange={e => setData('reason', e.target.value)}
                            placeholder="e.g. Compensation for service issue"
                            maxLength={255}
                            className="w-full bg-gray-800 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        />
                        {errors.reason && <p className="text-red-400 text-xs mt-1">{errors.reason}</p>}
                    </div>
                    <div className="flex gap-3 pt-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="flex-1 py-2 bg-gray-800 hover:bg-gray-700 rounded-xl text-sm font-semibold transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            disabled={processing || !data.points || !data.reason}
                            className="flex-1 py-2 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 rounded-xl text-sm font-semibold transition"
                        >
                            {processing ? 'Saving…' : 'Apply Adjustment'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

export default function AdminLoyaltyIndex({ loyaltyPoints }) {
    const { flash } = usePage().props;
    const [adjustTarget, setAdjustTarget] = useState(null);
    const [search, setSearch] = useState('');

    const rows = loyaltyPoints?.data ?? [];
    const filtered = search
        ? rows.filter(lp =>
            lp.user?.name?.toLowerCase().includes(search.toLowerCase()) ||
            lp.user?.email?.toLowerCase().includes(search.toLowerCase())
        )
        : rows;

    function goToPage(url) {
        if (url) router.visit(url, { preserveState: true });
    }

    return (
        <div className="min-h-screen bg-gray-950 text-white">
            <Head title="Admin — Loyalty Points" />

            {adjustTarget && (
                <AdjustModal target={adjustTarget} onClose={() => setAdjustTarget(null)} />
            )}

            {/* ── Header ── */}
            <div className="bg-gradient-to-r from-indigo-950 to-purple-950 border-b border-gray-800 px-6 py-8">
                <div className="max-w-6xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <p className="text-xs text-indigo-400 uppercase tracking-widest mb-1">Admin Panel</p>
                        <h1 className="text-2xl font-bold">Loyalty Points Overview</h1>
                        <p className="text-gray-400 text-sm mt-1">View and manually adjust client point balances.</p>
                    </div>
                    <a
                        href={route('admin.loyalty.analytics')}
                        className="px-4 py-2 bg-indigo-700 hover:bg-indigo-600 rounded-xl text-sm font-semibold transition whitespace-nowrap"
                    >
                        📊 View Analytics →
                    </a>
                </div>
            </div>

            <div className="max-w-6xl mx-auto px-4 py-8">
                <Flash flash={flash} />

                {/* ── Summary Cards ── */}
                <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                    {[
                        { label: 'Total Clients', value: loyaltyPoints?.total ?? 0 },
                        { label: 'Active Members', value: rows.filter(r => r.points > 0).length },
                        { label: 'Total Points in System', value: rows.reduce((s, r) => s + (r.points || 0), 0).toLocaleString() },
                        { label: 'Platinum Members', value: rows.filter(r => r.tier === 'platinum').length },
                    ].map(({ label, value }) => (
                        <div key={label} className="bg-gray-900 border border-gray-800 rounded-2xl p-4">
                            <p className="text-xs text-gray-500 mb-1">{label}</p>
                            <p className="text-2xl font-bold text-white">{value}</p>
                        </div>
                    ))}
                </div>

                {/* ── Search ── */}
                <div className="mb-4">
                    <input
                        type="text"
                        value={search}
                        onChange={e => setSearch(e.target.value)}
                        placeholder="Search by name or email…"
                        className="w-full md:w-80 bg-gray-900 border border-gray-700 rounded-xl px-4 py-2 text-sm text-white placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                </div>

                {/* ── Table ── */}
                <div className="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-gray-800 bg-gray-900/80">
                                    {['Client', 'Tier', 'Balance', 'Total Earned', 'Redeemed', 'Expired', 'Last Earned', 'Actions'].map(h => (
                                        <th key={h} className="text-left px-4 py-3 text-xs text-gray-500 uppercase tracking-wider whitespace-nowrap">{h}</th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {filtered.length === 0 && (
                                    <tr>
                                        <td colSpan={8} className="text-center py-12 text-gray-600">No loyalty records found.</td>
                                    </tr>
                                )}
                                {filtered.map(lp => (
                                    <tr key={lp.id} className="border-b border-gray-800/50 hover:bg-gray-800/30 transition">
                                        <td className="px-4 py-3">
                                            <div>
                                                <p className="font-medium text-white">{lp.user?.name ?? '—'}</p>
                                                <p className="text-xs text-gray-500">{lp.user?.email ?? '—'}</p>
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <span className={`px-2 py-1 rounded-full text-xs font-semibold border ${TIER_COLORS[lp.tier] || TIER_COLORS.bronze}`}>
                                                {TIER_ICONS[lp.tier] || ''} {lp.tier}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 font-bold text-indigo-400">{(lp.points ?? 0).toLocaleString()}</td>
                                        <td className="px-4 py-3 text-emerald-400">{(lp.total_earned ?? 0).toLocaleString()}</td>
                                        <td className="px-4 py-3 text-blue-400">{(lp.total_redeemed ?? 0).toLocaleString()}</td>
                                        <td className="px-4 py-3 text-red-400">{(lp.total_expired ?? 0).toLocaleString()}</td>
                                        <td className="px-4 py-3 text-gray-500 text-xs">
                                            {lp.last_earned_at ? new Date(lp.last_earned_at).toLocaleDateString() : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <button
                                                onClick={() => setAdjustTarget(lp)}
                                                className="px-3 py-1 bg-indigo-700 hover:bg-indigo-600 rounded-lg text-xs font-semibold transition"
                                            >
                                                Adjust
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* ── Pagination ── */}
                {loyaltyPoints?.links && loyaltyPoints.links.length > 3 && (
                    <div className="flex justify-center gap-2 mt-6 flex-wrap">
                        {loyaltyPoints.links.map((link, i) => (
                            <button
                                key={i}
                                onClick={() => goToPage(link.url)}
                                disabled={!link.url}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                                className={`px-3 py-1.5 rounded-lg text-xs font-medium transition ${
                                    link.active ? 'bg-indigo-600 text-white' : link.url ? 'bg-gray-800 text-gray-400 hover:bg-gray-700' : 'bg-gray-900 text-gray-700 cursor-not-allowed'
                                }`}
                            />
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}
