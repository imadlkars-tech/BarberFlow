import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';

const TX_ICONS  = { earn: '⬆️', redeem: '🎁', expire: '⏰', adjust: '⚙️', refund: '↩️' };
const TX_COLORS = {
    earn:   'text-emerald-400 bg-emerald-500/10 border-emerald-500/20',
    redeem: 'text-blue-400 bg-blue-500/10 border-blue-500/20',
    expire: 'text-red-400 bg-red-500/10 border-red-500/20',
    adjust: 'text-purple-400 bg-purple-500/10 border-purple-500/20',
    refund: 'text-yellow-400 bg-yellow-500/10 border-yellow-500/20',
};

const FILTERS = ['all', 'earn', 'redeem', 'expire', 'adjust', 'refund'];

export default function LoyaltyHistory({ transactions, balance, tier }) {
    const [activeFilter, setActiveFilter] = useState('all');

    const rows = transactions?.data ?? [];
    const filtered = activeFilter === 'all' ? rows : rows.filter(tx => tx.type === activeFilter);

    function goToPage(url) {
        if (url) router.visit(url, { preserveState: true });
    }

    return (
        <div className="min-h-screen bg-gray-950 text-white">
            <Head title="Points History" />

            {/* ── Header ── */}
            <div className="bg-gradient-to-r from-indigo-900 to-purple-900 px-6 py-8 shadow-2xl">
                <div className="max-w-4xl mx-auto flex items-center justify-between">
                    <div>
                        <Link href={route('loyalty.dashboard')} className="text-xs text-indigo-300 hover:text-white mb-2 block transition">
                            ← Back to Dashboard
                        </Link>
                        <h1 className="text-2xl font-bold">Transaction History</h1>
                        <p className="text-indigo-300 text-sm mt-1">Complete record of your loyalty points activity</p>
                    </div>
                    <div className="text-right">
                        <p className="text-xs text-indigo-400 uppercase tracking-widest mb-1">Current Balance</p>
                        <p className="text-3xl font-bold">{balance?.toLocaleString()}</p>
                        <p className="text-xs text-indigo-300">points</p>
                    </div>
                </div>
            </div>

            <div className="max-w-4xl mx-auto px-4 py-6">
                {/* ── Filters ── */}
                <div className="flex gap-2 overflow-x-auto pb-2 mb-6">
                    {FILTERS.map(f => (
                        <button
                            key={f}
                            onClick={() => setActiveFilter(f)}
                            className={`px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition ${activeFilter === f ? 'bg-indigo-600 text-white' : 'bg-gray-800 text-gray-400 hover:bg-gray-700'}`}
                        >
                            {f === 'all' ? 'All Types' : `${TX_ICONS[f]} ${f.charAt(0).toUpperCase() + f.slice(1)}`}
                        </button>
                    ))}
                </div>

                {/* ── Transaction List ── */}
                {filtered.length > 0 ? (
                    <div className="space-y-3">
                        {filtered.map(tx => (
                            <div
                                key={tx.id}
                                className={`flex items-start justify-between p-4 rounded-xl border ${TX_COLORS[tx.type] || 'bg-gray-900 border-gray-800 text-gray-300'} transition hover:brightness-110`}
                            >
                                <div className="flex items-start gap-3">
                                    <span className="text-xl mt-0.5">{TX_ICONS[tx.type] || '•'}</span>
                                    <div>
                                        <p className="text-sm font-medium text-gray-100">{tx.description || tx.type}</p>
                                        <p className="text-xs text-gray-500 mt-0.5">
                                            {new Date(tx.created_at).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })}
                                        </p>
                                        {tx.reservation && (
                                            <p className="text-xs text-gray-600 mt-0.5">
                                                Reservation #{tx.reservation.id} — {tx.reservation.reservation_date}
                                            </p>
                                        )}
                                        {tx.expires_at && tx.type === 'earn' && (
                                            <p className={`text-xs mt-0.5 ${new Date(tx.expires_at) < new Date() ? 'text-red-400' : 'text-gray-500'}`}>
                                                {new Date(tx.expires_at) < new Date() ? '⏰ Expired' : `Expires ${new Date(tx.expires_at).toLocaleDateString()}`}
                                            </p>
                                        )}
                                    </div>
                                </div>
                                <div className="text-right shrink-0 ml-4">
                                    <p className={`text-base font-bold ${tx.points > 0 ? 'text-emerald-400' : 'text-red-400'}`}>
                                        {tx.points > 0 ? '+' : ''}{tx.points}
                                    </p>
                                    <p className="text-xs text-gray-500">bal: {tx.balance_after}</p>
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <div className="text-center py-20 text-gray-600">
                        <p className="text-4xl mb-3">📋</p>
                        <p className="text-lg font-semibold text-gray-400">No transactions found</p>
                        <p className="text-sm">Try a different filter or complete a booking to start earning.</p>
                    </div>
                )}

                {/* ── Pagination ── */}
                {transactions?.links && transactions.links.length > 3 && (
                    <div className="flex justify-center gap-2 mt-8 flex-wrap">
                        {transactions.links.map((link, i) => (
                            <button
                                key={i}
                                onClick={() => goToPage(link.url)}
                                disabled={!link.url}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                                className={`px-3 py-1.5 rounded-lg text-xs font-medium transition ${
                                    link.active
                                        ? 'bg-indigo-600 text-white'
                                        : link.url
                                            ? 'bg-gray-800 text-gray-400 hover:bg-gray-700'
                                            : 'bg-gray-900 text-gray-700 cursor-not-allowed'
                                }`}
                            />
                        ))}
                    </div>
                )}

                {/* ── Summary Footer ── */}
                <div className="mt-8 p-4 rounded-xl bg-gray-900 border border-gray-800 text-xs text-gray-500 flex justify-between">
                    <span>Showing {filtered.length} of {rows.length} transactions</span>
                    <span>Page {transactions?.current_page} / {transactions?.last_page}</span>
                </div>
            </div>
        </div>
    );
}
