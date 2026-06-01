import React, { useEffect, useRef, useState } from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link, router } from '@inertiajs/react';

let stripeScriptPromise;

function loadStripeJs() {
    if (window.Stripe) {
        return Promise.resolve(window.Stripe);
    }

    if (!stripeScriptPromise) {
        stripeScriptPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://js.stripe.com/v3/';
            script.async = true;
            script.onload = () => resolve(window.Stripe);
            script.onerror = () => reject(new Error('Unable to load Stripe card form.'));
            document.head.appendChild(script);
        });
    }

    return stripeScriptPromise;
}

export default function Checkout({ reservation, stripeKey = '', stripeConfigured = false, paymentCurrency = 'MAD' }) {
    const cardMountRef = useRef(null);
    const cardElementRef = useRef(null);
    const stripeRef = useRef(null);
    const [clientSecret, setClientSecret] = useState('');
    const [paymentIntentId, setPaymentIntentId] = useState('');
    const [isReady, setIsReady] = useState(false);
    const [isPaying, setIsPaying] = useState(false);
    const [error, setError] = useState('');
    const [localCard, setLocalCard] = useState({
        cardholder_name: reservation?.user?.name || '',
        card_number: '4242 4242 4242 4242',
        expiry: '12/34',
        cvc: '123',
    });

    const isLocalCardReady = localCard.cardholder_name.trim()
        && localCard.card_number.replace(/\D/g, '').length >= 13
        && /^(0[1-9]|1[0-2])\/[0-9]{2}$/.test(localCard.expiry)
        && /^[0-9]{3,4}$/.test(localCard.cvc);

    useEffect(() => {
        let cancelled = false;

        async function prepareCardPayment() {
            if (!stripeConfigured || !stripeKey || !reservation?.id) {
                return;
            }

            setError('');

            try {
                const Stripe = await loadStripeJs();
                if (cancelled) {
                    return;
                }

                const response = await fetch('/payments/intent', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ reservation_id: reservation.id }),
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload?.message || 'Unable to prepare card payment.');
                }

                if (!payload?.payment?.client_secret || !payload?.payment?.payment_intent_id) {
                    throw new Error('Stripe did not return a usable card payment session.');
                }

                const stripe = Stripe(stripeKey);
                const elements = stripe.elements();
                const card = elements.create('card', {
                    hidePostalCode: true,
                    style: {
                        base: {
                            color: '#111827',
                            fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif',
                            fontSize: '16px',
                            '::placeholder': { color: '#9ca3af' },
                        },
                        invalid: { color: '#dc2626' },
                    },
                });

                card.mount(cardMountRef.current);
                card.on('change', (event) => {
                    setError(event.error?.message || '');
                });

                stripeRef.current = stripe;
                cardElementRef.current = card;
                setClientSecret(payload.payment.client_secret);
                setPaymentIntentId(payload.payment.payment_intent_id);
                setIsReady(true);
            } catch (err) {
                if (!cancelled) {
                    setError(err.message || 'Unable to prepare card payment.');
                }
            }
        }

        prepareCardPayment();

        return () => {
            cancelled = true;
            if (cardElementRef.current) {
                cardElementRef.current.destroy();
                cardElementRef.current = null;
            }
        };
    }, [reservation?.id, stripeConfigured, stripeKey]);

    const payByCard = async (event) => {
        event.preventDefault();

        if (!stripeConfigured) {
            await confirmLocalCard();
            return;
        }

        if (!stripeRef.current || !cardElementRef.current || !clientSecret || isPaying) {
            return;
        }

        setIsPaying(true);
        setError('');

        try {
            const result = await stripeRef.current.confirmCardPayment(clientSecret, {
                payment_method: {
                    card: cardElementRef.current,
                    billing_details: {
                        name: reservation?.user?.name || '',
                    },
                },
            });

            if (result.error) {
                throw new Error(result.error.message || 'Card payment failed.');
            }

            if (result.paymentIntent?.status !== 'succeeded') {
                throw new Error('Card payment is not complete yet.');
            }

            const verifyResponse = await fetch('/payments/intent/verify', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    reservation_id: reservation.id,
                    payment_intent_id: result.paymentIntent.id || paymentIntentId,
                }),
            });
            const verifyPayload = await verifyResponse.json().catch(() => ({}));

            if (!verifyResponse.ok || !verifyPayload?.paid) {
                throw new Error(verifyPayload?.message || 'Stripe payment could not be verified.');
            }

            router.visit(`/payment/success?reservation_id=${reservation.id}`);
        } catch (err) {
            setError(err.message || 'Card payment failed.');
            setIsPaying(false);
        }
    };

    const confirmLocalCard = async () => {
        if (!isLocalCardReady || isPaying) {
            return;
        }

        setIsPaying(true);
        setError('');

        try {
            const response = await fetch('/payments/local-card', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    reservation_id: reservation.id,
                    ...localCard,
                }),
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok || !payload?.paid) {
                throw new Error(payload?.message || 'Card confirmation failed.');
            }

            router.visit(`/payment/success?reservation_id=${reservation.id}`);
        } catch (err) {
            setError(err.message || 'Card confirmation failed.');
            setIsPaying(false);
        }
    };

    return (
        <ClientLayout>
            <Head title="Checkout" />

            <div className="py-12 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="bg-white dark:bg-gray-800 rounded-[2rem] shadow-xl border border-gray-100 dark:border-gray-700 p-8">
                    <h1 className="text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                        Pay by bank card
                    </h1>
                    <p className="mt-2 text-sm font-medium text-gray-500">
                        Enter your card details securely with Stripe. Your reservation is confirmed after the card is approved.
                    </p>

                    <div className="mt-8 divide-y divide-gray-100 dark:divide-gray-700">
                        <Info label="Barber" value={reservation?.barber?.user?.name || 'Barber'} />
                        <Info label="Date" value={reservation?.reservation_date || '--'} />
                        <Info label="Time" value={`${reservation?.start_time || '--:--'} - ${reservation?.end_time || '--:--'}`} />
                        <Info label="Total" value={`${parseFloat(reservation?.total_price || 0).toFixed(2)} ${paymentCurrency}`} strong />
                    </div>

                    <form onSubmit={payByCard} className="mt-8 space-y-5">
                        <div>
                            <label className="mb-3 block text-[10px] font-black uppercase tracking-widest text-gray-400">
                                Bank card information
                            </label>
                            {stripeConfigured ? (
                                <div className="min-h-[56px] rounded-2xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                                    <div ref={cardMountRef} />
                                    {!isReady && (
                                        <div className="text-sm font-bold text-gray-400">Loading secure card form...</div>
                                    )}
                                </div>
                            ) : (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <input
                                        type="text"
                                        value={localCard.cardholder_name}
                                        onChange={(event) => setLocalCard((card) => ({ ...card, cardholder_name: event.target.value }))}
                                        placeholder="Cardholder name"
                                        className="rounded-2xl border-gray-200 bg-white px-5 py-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    />
                                    <input
                                        type="text"
                                        inputMode="numeric"
                                        value={localCard.card_number}
                                        onChange={(event) => setLocalCard((card) => ({ ...card, card_number: event.target.value }))}
                                        placeholder="4242 4242 4242 4242"
                                        className="rounded-2xl border-gray-200 bg-white px-5 py-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    />
                                    <input
                                        type="text"
                                        inputMode="numeric"
                                        value={localCard.expiry}
                                        onChange={(event) => setLocalCard((card) => ({ ...card, expiry: event.target.value }))}
                                        placeholder="MM/YY"
                                        className="rounded-2xl border-gray-200 bg-white px-5 py-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    />
                                    <input
                                        type="text"
                                        inputMode="numeric"
                                        value={localCard.cvc}
                                        onChange={(event) => setLocalCard((card) => ({ ...card, cvc: event.target.value }))}
                                        placeholder="CVC"
                                        className="rounded-2xl border-gray-200 bg-white px-5 py-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    />
                                </div>
                            )}
                            {!stripeConfigured && (
                                <p className="mt-3 text-xs font-bold text-gray-500">
                                    Local test payment is enabled because Stripe test keys are not configured.
                                </p>
                            )}
                        </div>

                        {error && (
                            <div className="rounded-lg border-l-4 border-red-500 bg-red-50 p-4 text-xs font-bold uppercase tracking-wider text-red-700">
                                {error}
                            </div>
                        )}

                        <div className="flex flex-col gap-3 sm:flex-row">
                            <button
                                type="submit"
                                disabled={stripeConfigured ? (!isReady || isPaying) : (!isLocalCardReady || isPaying)}
                                className={`flex-1 rounded-2xl px-6 py-4 text-center text-xs font-black uppercase tracking-widest ${
                                    (stripeConfigured ? !isReady : !isLocalCardReady) || isPaying
                                        ? 'cursor-not-allowed bg-gray-200 text-gray-400'
                                        : 'bg-[var(--color-primary)] text-white hover:bg-[#002030]'
                                }`}
                            >
                                {isPaying ? 'Confirming card...' : 'Confirm card payment'}
                            </button>
                            <Link
                                href="/reservations"
                                className="flex-1 rounded-2xl bg-gray-100 px-6 py-4 text-center text-xs font-black uppercase tracking-widest text-gray-700 dark:bg-gray-900 dark:text-gray-200"
                            >
                                View Reservations
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </ClientLayout>
    );
}

function Info({ label, value, strong = false }) {
    return (
        <div className="flex justify-between gap-6 py-4">
            <span className="text-sm font-bold text-gray-500">{label}</span>
            <span className={`${strong ? 'text-xl text-[var(--color-primary)]' : 'text-sm text-gray-900 dark:text-white'} text-right font-black`}>
                {value}
            </span>
        </div>
    );
}
