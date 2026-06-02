import React, { useState } from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

export default function Plans({ plans = [], activePlan = null, subscription = null }) {
    const { flash = {} } = usePage().props || {};
    const [loadingPlanId, setLoadingPlanId] = useState(null);
    const [actionLoading, setActionLoading] = useState(false);

    const handleSubscribe = (planId) => {
        setLoadingPlanId(planId);
        router.post('/subscribe', { plan_id: planId }, {
            onFinish: () => setLoadingPlanId(null)
        });
    };

    const handlePortalRedirect = () => {
        setActionLoading(true);
        router.get('/subscription/portal', {}, {
            onFinish: () => setActionLoading(false)
        });
    };

    const handleCancel = () => {
        if (confirm('Are you sure you want to cancel your subscription? You will lose Pro/Premium features at the end of your billing cycle.')) {
            setActionLoading(true);
            router.post('/subscription/cancel', {}, {
                onFinish: () => setActionLoading(false)
            });
        }
    };

    const handleResume = () => {
        setActionLoading(true);
        router.post('/subscription/resume', {}, {
            onFinish: () => setActionLoading(false)
        });
    };

    // Helper to format features names beautifully
    const featureLabels = {
        max_bookings_month: (val) => val === -1 ? 'Unlimited appointments' : `${val} appointments per month`,
        chat_access: (val) => val ? 'Direct chat with barbers' : 'No chat access',
        advanced_analytics: (val) => val ? 'Advanced analytics dashboard' : 'Basic analytics',
        ai_recommendations: (val) => val ? 'AI-powered haircut recommendations' : 'No AI style assistant',
    };

    return (
        <ClientLayout>
            <Head title="Subscription Plans" />

            <div className="bg-[#f5f7f8] dark:bg-gray-950 min-h-screen py-16 px-4 sm:px-6 lg:px-8">
                <div className="max-w-7xl mx-auto">
                    {/* Header */}
                    <div className="text-center max-w-3xl mx-auto mb-16">
                        <div className="mb-4 inline-flex rounded-full border border-[var(--color-primary)]/15 bg-[var(--color-primary)]/5 px-4 py-1.5 text-xs font-black uppercase tracking-widest text-[var(--color-primary)]">
                            Pricing Plans
                        </div>
                        <h1 className="text-4xl font-black tracking-tight text-gray-950 dark:text-white sm:text-5xl">
                            Choose the plan that fits your style.
                        </h1>
                        <p className="mt-4 text-base font-medium text-gray-500 leading-8">
                            Select a plan to unlock advanced booking capacity, direct chat access, advanced analytics, and AI recommendations.
                        </p>
                    </div>

                    {/* Flash messages / alerts */}
                    {flash.success && (
                        <div className="max-w-4xl mx-auto mb-10 p-5 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-800 font-bold flex items-center gap-3">
                            <svg className="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <div>{flash.success}</div>
                        </div>
                    )}
                    {flash.error && (
                        <div className="max-w-4xl mx-auto mb-10 p-5 rounded-2xl bg-red-50 border border-red-100 text-red-800 font-bold flex items-center gap-3">
                            <svg className="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <div>{flash.error}</div>
                        </div>
                    )}

                    {/* Subscription Status Panel */}
                    {subscription && (
                        <div className="max-w-4xl mx-auto mb-12 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                            <div>
                                <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">Subscription Management</div>
                                <h2 className="text-xl font-black text-gray-900 dark:text-white mt-1">
                                    Current Plan: <span className="text-[var(--color-primary)]">{activePlan?.name || 'Free'}</span>
                                </h2>
                                <p className="text-sm font-medium text-gray-500 mt-2">
                                    {subscription.stripe_status === 'cancelled' ? (
                                        <span className="text-amber-600 font-bold">
                                            Your subscription was cancelled and will expire on {new Date(subscription.ends_at).toLocaleDateString()}.
                                        </span>
                                    ) : (
                                        <span>
                                            Active subscription. Next payment on {new Date(subscription.current_period_end).toLocaleDateString()}.
                                        </span>
                                    )}
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-3">
                                {subscription.stripe_status === 'cancelled' ? (
                                    <button
                                        onClick={handleResume}
                                        disabled={actionLoading}
                                        className="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-3 text-xs font-black uppercase tracking-widest text-white transition disabled:opacity-50"
                                    >
                                        {actionLoading ? 'Resuming...' : 'Resume Subscription'}
                                    </button>
                                ) : (
                                    <>
                                        <button
                                            onClick={handlePortalRedirect}
                                            disabled={actionLoading}
                                            className="rounded-xl border border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 px-5 py-3 text-xs font-black uppercase tracking-widest text-gray-700 dark:text-white transition disabled:opacity-50"
                                        >
                                            {actionLoading ? 'Loading Portal...' : 'Billing Portal'}
                                        </button>
                                        <button
                                            onClick={handleCancel}
                                            disabled={actionLoading}
                                            className="rounded-xl border border-red-200 bg-white hover:bg-red-50 dark:border-red-900/40 dark:bg-gray-950 px-5 py-3 text-xs font-black uppercase tracking-widest text-red-600 transition disabled:opacity-50"
                                        >
                                            {actionLoading ? 'Processing...' : 'Cancel Subscription'}
                                        </button>
                                    </>
                                )}
                            </div>
                        </div>
                    )}

                    {/* Pricing Grids */}
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
                        {plans.map((plan) => {
                            const isActive = activePlan && activePlan.id === plan.id;
                            const isFree = plan.slug === 'free';
                            const isPro = plan.slug === 'pro';
                            const isPremium = plan.slug === 'premium';

                            // Determine card appearance classes
                            let cardClass = 'relative flex flex-col justify-between rounded-3xl border bg-white p-8 shadow-sm transition hover:shadow-md dark:bg-gray-900 ';
                            if (isPro) {
                                cardClass += 'border-[var(--color-primary)] ring-1 ring-[var(--color-primary)]/20 dark:border-blue-500 ';
                            } else {
                                cardClass += 'border-gray-100 dark:border-gray-800 ';
                            }

                            return (
                                <div key={plan.id} className={cardClass}>
                                    {isPro && (
                                        <span className="absolute top-0 right-8 -translate-y-1/2 rounded-full bg-[var(--color-primary)] px-4 py-1 text-[10px] font-black uppercase tracking-widest text-white">
                                            Most Popular
                                        </span>
                                    )}

                                    <div>
                                        <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-wider">{plan.name}</h3>
                                        <p className="mt-3 text-sm text-gray-500 min-h-[40px] leading-6">{plan.description}</p>
                                        
                                        {/* Price */}
                                        <div className="mt-6 flex items-baseline">
                                            <span className="text-4xl font-black text-gray-900 dark:text-white">${parseFloat(plan.price).toFixed(2)}</span>
                                            <span className="ml-1 text-sm font-bold text-gray-400">/ {plan.billing_interval}</span>
                                        </div>

                                        {/* Features List */}
                                        <ul className="mt-8 space-y-4 border-t border-gray-100 dark:border-gray-800 pt-8">
                                            {Object.entries(plan.features).map(([key, val]) => {
                                                const hasFeature = val !== false && val !== 0;
                                                return (
                                                    <li key={key} className="flex items-center gap-3">
                                                        {hasFeature ? (
                                                            <svg className="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                        ) : (
                                                            <svg className="w-5 h-5 text-gray-300 dark:text-gray-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                        )}
                                                        <span className={`text-sm ${hasFeature ? 'text-gray-700 dark:text-gray-300 font-bold' : 'text-gray-400 font-medium'}`}>
                                                            {featureLabels[key] ? featureLabels[key](val) : `${key}: ${val}`}
                                                        </span>
                                                    </li>
                                                );
                                            })}
                                        </ul>
                                    </div>

                                    {/* Action Button */}
                                    <div className="mt-8 pt-6 border-t border-gray-100 dark:border-gray-800">
                                        {isActive ? (
                                            <button
                                                disabled
                                                className="w-full rounded-2xl bg-gray-100 dark:bg-gray-800 text-gray-400 py-4 text-xs font-black uppercase tracking-widest cursor-default text-center"
                                            >
                                                Current Plan
                                            </button>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() => handleSubscribe(plan.id)}
                                                disabled={loadingPlanId !== null}
                                                className={`w-full rounded-2xl py-4 text-xs font-black uppercase tracking-widest text-center transition disabled:opacity-50 ${
                                                    isPro 
                                                        ? 'bg-[var(--color-primary)] text-white hover:bg-blue-700 shadow-md hover:shadow-lg' 
                                                        : 'bg-gray-900 text-white hover:bg-gray-800 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-100'
                                                }`}
                                            >
                                                {loadingPlanId === plan.id ? 'Processing...' : (isFree ? 'Downgrade' : (activePlan && activePlan.price < plan.price ? 'Upgrade' : 'Subscribe'))}
                                            </button>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </ClientLayout>
    );
}
