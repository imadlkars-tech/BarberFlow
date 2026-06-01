import React, { useState } from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link, useForm, router, usePage } from '@inertiajs/react';
import QRCode from 'qrcode';

const STATUS_CONFIG = {
    pending:   { label: 'Pending',   bg: 'bg-yellow-100 dark:bg-yellow-900/30', text: 'text-yellow-700 dark:text-yellow-400', dot: 'bg-yellow-500' },
    confirmed: { label: 'Confirmed', bg: 'bg-green-100 dark:bg-green-900/30',   text: 'text-green-700 dark:text-green-400',   dot: 'bg-green-500' },
    cancelled: { label: 'Cancelled', bg: 'bg-red-100 dark:bg-red-900/30',       text: 'text-red-700 dark:text-red-400',       dot: 'bg-red-500' },
    completed: { label: 'Completed', bg: 'bg-blue-100 dark:bg-blue-900/30',     text: 'text-blue-700 dark:text-blue-400',     dot: 'bg-blue-500' },
};

function googleDirectionsUrl(location) {
    const hasCoordinates = location?.latitude && location?.longitude;
    const destination = hasCoordinates
        ? `${location.latitude},${location.longitude}`
        : [location?.address, location?.city, location?.state].filter(Boolean).join(', ');

    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}&travelmode=driving`;
}

function StatusBadge({ status }) {
    const config = STATUS_CONFIG[status] || STATUS_CONFIG.pending;
    return (
        <span className={`inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest ${config.bg} ${config.text}`}>
            <span className={`w-1.5 h-1.5 rounded-full ${config.dot}`}></span>
            <span>{config.label}</span>
        </span>
    );
}

function RescheduleModal({ reservation, onClose }) {
    const today = new Date().toISOString().split('T')[0];
    const { data, setData, put, processing, errors } = useForm({
        reservation_date: reservation?.reservation_date || today,
        start_time: reservation?.start_time?.substring(0, 5) || '09:00',
        end_time: reservation?.end_time?.substring(0, 5) || '09:30',
    });

    const handleTimeChange = (time) => {
        const [h, m] = time.split(':');
        const end = new Date();
        end.setHours(parseInt(h), parseInt(m) + 30);
        const endTime = `${String(end.getHours()).padStart(2, '0')}:${String(end.getMinutes()).padStart(2, '0')}`;
        setData({ ...data, start_time: time, end_time: endTime });
    };

    const submit = (e) => {
        e.preventDefault();
        put(`/reservations/${reservation.id}/reschedule`, {
            onSuccess: () => onClose(),
        });
    };

    const timeSlots = [];
    for (let h = 9; h < 18; h++) {
        timeSlots.push(`${String(h).padStart(2, '0')}:00`);
        timeSlots.push(`${String(h).padStart(2, '0')}:30`);
    }

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4" onClick={onClose}>
            <div className="bg-white dark:bg-gray-800 rounded-[2rem] shadow-2xl w-full max-w-lg border border-gray-100 dark:border-gray-700 overflow-hidden" onClick={e => e.stopPropagation()}>
                <div className="p-8 border-b border-gray-100 dark:border-gray-700">
                    <div className="flex justify-between items-center">
                        <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight">Reschedule <span className="text-[var(--color-primary)]">Appointment</span></h3>
                        <button onClick={onClose} className="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition text-xl font-bold">✕</button>
                    </div>
                    <p className="text-sm text-gray-500 mt-2">With {reservation?.barber?.user?.name || 'Barber'}</p>
                </div>

                <form onSubmit={submit} className="p-8 space-y-6">
                    <div>
                        <label className="block text-xs font-black text-gray-400 uppercase tracking-widest mb-3">New Date</label>
                        <input
                            type="date"
                            min={today}
                            value={data.reservation_date}
                            onChange={e => setData('reservation_date', e.target.value)}
                            className="w-full px-5 py-4 rounded-2xl bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent transition text-sm font-bold dark:text-white"
                        />
                        {errors.reservation_date && <p className="mt-2 text-xs text-red-600 font-bold">{errors.reservation_date}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-black text-gray-400 uppercase tracking-widest mb-3">New Time</label>
                        <div className="grid grid-cols-4 gap-2 max-h-48 overflow-y-auto pr-2">
                            {timeSlots.map(slot => (
                                <button
                                    key={slot}
                                    type="button"
                                    onClick={() => handleTimeChange(slot)}
                                    className={`py-3 rounded-xl text-xs font-black transition-all transform active:scale-95 ${
                                        data.start_time === slot
                                        ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900 shadow-lg'
                                        : 'bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 border border-gray-100 dark:border-gray-700'
                                    }`}
                                >
                                    {slot}
                                </button>
                            ))}
                        </div>
                        {errors.start_time && <p className="mt-2 text-xs text-red-600 font-bold">{errors.start_time}</p>}
                    </div>

                    {errors.error && (
                        <div className="p-4 bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 text-red-700 dark:text-red-400 text-xs font-bold rounded-lg">
                            {errors.error}
                        </div>
                    )}

                    <div className="flex space-x-4 pt-4">
                        <button
                            type="button"
                            onClick={onClose}
                            className="flex-1 py-4 rounded-2xl border-2 border-gray-200 dark:border-gray-700 text-sm font-black text-gray-500 uppercase tracking-widest hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className={`flex-1 py-4 rounded-2xl text-sm font-black uppercase tracking-widest shadow-xl transition-all transform hover:scale-[1.02] active:scale-100 ${
                                processing ? 'bg-gray-300 text-gray-500' : 'bg-[var(--color-primary)] text-white hover:bg-[#002030]'
                            }`}
                        >
                            {processing ? 'Saving...' : 'Reschedule'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

function ReviewModal({ reservation, onClose }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        reservation_id: reservation.id,
        rating: 5,
        comment: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/reviews', {
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4" onClick={onClose}>
            <div className="bg-white dark:bg-gray-800 rounded-[2rem] shadow-2xl w-full max-w-lg border border-gray-100 dark:border-gray-700 overflow-hidden" onClick={e => e.stopPropagation()}>
                <div className="p-8 border-b border-gray-100 dark:border-gray-700">
                    <div className="flex justify-between items-center">
                        <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight">Review Your <span className="text-[var(--color-primary)]">Experience</span></h3>
                        <button onClick={onClose} className="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition text-xl font-bold">✕</button>
                    </div>
                    <p className="text-sm text-gray-500 mt-2">How was your session with {reservation?.barber?.user?.name}?</p>
                </div>

                <form onSubmit={submit} className="p-8 space-y-6">
                    <div>
                        <label className="block text-xs font-black text-gray-400 uppercase tracking-widest mb-3 text-center">Your Rating</label>
                        <div className="flex justify-center space-x-3">
                            {[1, 2, 3, 4, 5].map((star) => (
                                <button
                                    key={star}
                                    type="button"
                                    onClick={() => setData('rating', star)}
                                    className={`text-3xl transition-all transform hover:scale-125 ${
                                        star <= data.rating ? 'text-yellow-400' : 'text-gray-200 dark:text-gray-700'
                                    }`}
                                >
                                    ★
                                </button>
                            ))}
                        </div>
                        {errors.rating && <p className="mt-2 text-xs text-red-600 font-bold text-center">{errors.rating}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-black text-gray-400 uppercase tracking-widest mb-3">Comments (Optional)</label>
                        <textarea
                            value={data.comment}
                            onChange={e => setData('comment', e.target.value)}
                            placeholder="Share your thoughts about the service..."
                            className="w-full px-5 py-4 rounded-2xl bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent transition text-sm font-bold dark:text-white min-h-[120px]"
                        ></textarea>
                        {errors.comment && <p className="mt-2 text-xs text-red-600 font-bold">{errors.comment}</p>}
                    </div>

                    <div className="flex space-x-4 pt-4">
                        <button
                            type="button"
                            onClick={onClose}
                            className="flex-1 py-4 rounded-2xl border-2 border-gray-200 dark:border-gray-700 text-sm font-black text-gray-500 uppercase tracking-widest hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                        >
                            Later
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className={`flex-1 py-4 rounded-2xl text-sm font-black uppercase tracking-widest shadow-xl transition-all transform hover:scale-[1.02] active:scale-100 ${
                                processing ? 'bg-gray-300 text-gray-500' : 'bg-[var(--color-primary)] text-white hover:bg-[#002030]'
                            }`}
                        >
                            {processing ? 'Saving...' : 'Submit Review'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

function CheckInQr({ reservation }) {
    const checkInUrl = reservation?.check_in_url || '';
    const [qrImageUrl, setQrImageUrl] = useState(reservation?.qr_image_url || '');
    const paymentStatus = reservation?.payment?.status || '';
    const canUseQr = reservation?.status === 'confirmed' || ['paid', 'completed'].includes(paymentStatus);

    React.useEffect(() => {
        let cancelled = false;

        if (!checkInUrl) {
            setQrImageUrl('');
            return undefined;
        }

        QRCode.toDataURL(checkInUrl, {
            errorCorrectionLevel: 'M',
            margin: 2,
            width: 260,
            color: {
                dark: '#111827',
                light: '#ffffff',
            },
        })
            .then((url) => {
                if (!cancelled) {
                    setQrImageUrl(url);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setQrImageUrl(reservation?.qr_image_url || '');
                }
            });

        return () => {
            cancelled = true;
        };
    }, [checkInUrl, reservation?.qr_image_url]);

    if (!reservation?.qr_code || reservation?.status === 'cancelled' || !canUseQr) {
        return null;
    }

    return (
        <div className="mt-4 flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900/70 sm:flex-row sm:items-center">
            <div className="rounded-2xl border border-gray-100 bg-white p-3 shadow-sm">
                {qrImageUrl ? (
                    <img src={qrImageUrl} alt="Reservation check-in QR code" className="h-36 w-36" />
                ) : (
                    <div className="flex h-36 w-36 items-center justify-center rounded-xl bg-gray-100 text-[10px] font-black uppercase tracking-widest text-gray-400">
                        QR
                    </div>
                )}
            </div>
            <div className="min-w-0 flex-1">
                <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">Check-in pass</div>
                <p className="mt-1 text-sm font-bold text-gray-700 dark:text-gray-200">
                    Show this QR to your assigned barber. Only that barber can verify this reservation.
                </p>
                {reservation.checked_in_at && (
                    <p className="mt-2 text-xs font-black uppercase tracking-widest text-green-600">
                        Checked in
                    </p>
                )}
            </div>
        </div>
    );
}

export default function Reservations({ reservations = [], counts = {} }) {
    const { flash } = usePage().props;
    const [activeTab, setActiveTab] = useState('upcoming');
    const [payingId, setPayingId] = useState(null);
    const [cancellingId, setCancellingId] = useState(null);
    const [rescheduleRes, setRescheduleRes] = useState(null);
    const [reviewRes, setReviewRes] = useState(null);

    const today = new Date().toISOString().split('T')[0];

    const filtered = reservations.filter(res => {
        if (activeTab === 'upcoming') {
            return (res?.reservation_date >= today) && res?.status !== 'cancelled';
        }
        if (activeTab === 'past') {
            return res?.reservation_date < today && res?.status !== 'cancelled';
        }
        if (activeTab === 'cancelled') {
            return res?.status === 'cancelled';
        }
        return true;
    });

    const tabs = [
        { key: 'upcoming', label: 'Upcoming', count: counts?.upcoming || 0, icon: '📅' },
        { key: 'past', label: 'History', count: counts?.past || 0, icon: '📋' },
        { key: 'cancelled', label: 'Cancelled', count: counts?.cancelled || 0, icon: '✕' },
    ];

    const handlePayment = (reservationId) => {
        setPayingId(reservationId);
        router.post(`/checkout/${reservationId}`, {}, {
            onFinish: () => setPayingId(null),
        });
    };

    const handleCancel = (reservationId) => {
        setCancellingId(reservationId);
        router.put(`/reservations/${reservationId}/cancel`, {}, {
            preserveScroll: true,
            onFinish: () => setCancellingId(null),
        });
    };

    return (
        <ClientLayout>
            <Head title="My Appointments" />
            <div className="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                {/* Header */}
                <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-10 gap-4">
                    <div>
                        <h1 className="text-3xl md:text-4xl font-black text-gray-900 dark:text-white tracking-tighter">My <span className="text-[var(--color-primary)]">Appointments</span></h1>
                        <p className="text-gray-500 font-medium mt-2">Manage and track your grooming sessions</p>
                    </div>
                    <Link href="/barbers" className="inline-flex min-h-12 items-center justify-center rounded-lg bg-[var(--color-primary)] px-6 py-3 text-sm font-black uppercase tracking-widest text-white shadow-sm transition hover:bg-[#002030]">
                        Book New
                    </Link>
                </div>

                {/* Flash Messages */}
                {flash?.success && (
                    <div className="mb-8 p-5 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-2xl flex items-center space-x-3">
                        <span className="text-green-600 text-lg">✓</span>
                        <span className="text-sm font-bold text-green-700 dark:text-green-400">{flash.success}</span>
                    </div>
                )}
                {flash?.error && (
                    <div className="mb-8 p-5 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-2xl flex items-center space-x-3">
                        <span className="text-red-600 text-lg">!</span>
                        <span className="text-sm font-bold text-red-700 dark:text-red-400">{flash.error}</span>
                    </div>
                )}

                {/* Tabs */}
                <div className="flex space-x-2 mb-8 overflow-x-auto pb-2">
                    {tabs.map(tab => (
                        <button
                            key={tab.key}
                            onClick={() => setActiveTab(tab.key)}
                            className={`flex items-center space-x-2 px-6 py-3.5 rounded-2xl text-xs font-black uppercase tracking-widest transition-all whitespace-nowrap ${
                                activeTab === tab.key
                                ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900 shadow-xl'
                                : 'bg-white dark:bg-gray-800 text-gray-500 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700'
                            }`}
                        >
                            <span>{tab.icon}</span>
                            <span>{tab.label}</span>
                            <span className={`ml-1 px-2 py-0.5 rounded-full text-[10px] ${
                                activeTab === tab.key
                                ? 'bg-white/20 dark:bg-gray-900/20'
                                : 'bg-gray-100 dark:bg-gray-700'
                            }`}>{tab.count}</span>
                        </button>
                    ))}
                </div>

                {/* Reservations List */}
                {filtered.length > 0 ? (
                    <div className="space-y-4">
                        {filtered.map((res) => (
                            <div key={res.id} className="overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm transition-all hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                                <div className="flex flex-col md:flex-row md:items-center justify-between p-6 md:p-8">
                                    {/* Left: Date + Barber */}
                                    <div className="flex items-center space-x-6 mb-4 md:mb-0">
                                        {/* Date Block */}
                                        <div className="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-2xl text-center min-w-[80px] border border-gray-100 dark:border-gray-700">
                                            <div className="text-[10px] font-black uppercase text-gray-400 tracking-widest">
                                                {res?.reservation_date ? new Date(res.reservation_date).toLocaleString('default', { month: 'short' }) : '--'}
                                            </div>
                                            <div className="text-2xl font-black text-gray-900 dark:text-white">
                                                {res?.reservation_date ? new Date(res.reservation_date).getDate() : '--'}
                                            </div>
                                            <div className="text-[10px] font-bold text-gray-400">
                                                {res?.reservation_date ? new Date(res.reservation_date).toLocaleString('default', { weekday: 'short' }) : '--'}
                                            </div>
                                        </div>

                                        {/* Barber Info */}
                                        <div className="flex items-center space-x-4">
                                            {res?.barber?.user?.avatar_url ? (
                                                <img
                                                    src={res.barber.user.avatar_url}
                                                    alt={res?.barber?.user?.name || 'Barber'}
                                                    className="h-12 w-12 rounded-2xl object-cover shadow-lg"
                                                />
                                            ) : (
                                                <div className="w-12 h-12 rounded-2xl bg-[var(--color-primary)] flex items-center justify-center text-white font-black text-sm shadow-lg">
                                                    {res?.barber?.user?.name?.charAt(0) || 'B'}
                                                </div>
                                            )}
                                            <div>
                                                <div className="text-sm font-black text-gray-900 dark:text-white">{res?.barber?.user?.name || 'Barber'}</div>
                                                <div className="text-xs text-gray-500 font-medium">
                                                    {res?.start_time?.substring(0, 5) || '--:--'} — {res?.end_time?.substring(0, 5) || '--:--'}
                                                </div>
                                                {res?.total_price && (
                                                    <div className="text-xs font-black text-[var(--color-primary)] mt-0.5">{parseFloat(res.total_price).toFixed(2)} MAD</div>
                                                )}
                                                {res?.barber?.barber_shop?.location && (
                                                    <a
                                                        href={googleDirectionsUrl(res.barber.barber_shop.location)}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="mt-1 inline-block text-[10px] font-black uppercase tracking-widest text-gray-400 hover:text-[var(--color-primary)]"
                                                    >
                                                        Directions to {res.barber.barber_shop.name || 'shop'} - {res.barber.barber_shop.location.city}
                                                    </a>
                                                )}
                                            </div>
                                        </div>
                                    </div>

                                    {/* Right: Status + Actions */}
                                    <div className="flex w-full flex-col gap-3 md:w-auto md:items-end">
                                        <StatusBadge status={res?.status} />

                                        {activeTab === 'upcoming' && (
                                            <div className="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:justify-end">
                                                {res?.status === 'pending' && (
                                                    <button
                                                        onClick={() => handlePayment(res.id)}
                                                        disabled={payingId === res.id}
                                                        className={`min-h-10 rounded-lg px-4 py-2.5 text-[10px] font-black uppercase tracking-widest transition-all ${
                                                            payingId === res.id
                                                            ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                                            : 'bg-[var(--color-primary)] text-white hover:bg-[#002030] shadow-lg'
                                                        }`}
                                                    >
                                                        {payingId === res.id ? 'Loading...' : 'Pay Now'}
                                                    </button>
                                                )}
                                                <button
                                                    type="button"
                                                    onClick={() => setRescheduleRes(res)}
                                                    className="min-h-10 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-[10px] font-black uppercase tracking-widest text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700"
                                                >
                                                    Reschedule
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => handleCancel(res.id)}
                                                    disabled={cancellingId === res.id}
                                                    className="min-h-10 rounded-lg border border-red-100 bg-white px-4 py-2.5 text-[10px] font-black uppercase tracking-widest text-red-600 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-red-900/40 dark:bg-gray-900"
                                                >
                                                    {cancellingId === res.id ? 'Cancelling' : 'Cancel'}
                                                </button>
                                            </div>
                                        )}

                                        {activeTab === 'past' && res?.status === 'confirmed' && (
                                            <div className="flex flex-wrap justify-end gap-2">
                                                {res?.reviews?.length > 0 ? (
                                                    <span className="px-4 py-2.5 rounded-xl bg-green-50 dark:bg-green-900/20 text-[10px] font-black uppercase tracking-widest text-green-600 dark:text-green-400 border border-green-200 dark:border-green-800">
                                                        Reviewed ★{res.reviews[0].rating}
                                                    </span>
                                                ) : (
                                                    <button
                                                        onClick={() => setReviewRes(res)}
                                                        className="px-4 py-2.5 rounded-xl bg-[var(--color-primary)] text-white text-[10px] font-black uppercase tracking-widest shadow-lg hover:bg-[#002030] transition-all transform hover:scale-105 active:scale-95"
                                                    >
                                                        Rate & Review
                                                    </button>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                </div>
                                {activeTab === 'upcoming' && (
                                    <div className="px-6 pb-6 md:px-8">
                                        <CheckInQr reservation={res} />
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                ) : (
                    <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-20 text-center">
                        <div className="text-6xl mb-6 opacity-30">
                            {activeTab === 'upcoming' ? '📅' : activeTab === 'past' ? '📋' : '✕'}
                        </div>
                        <p className="text-gray-400 font-bold uppercase tracking-widest text-sm mb-4">
                            {activeTab === 'upcoming' && 'No upcoming appointments'}
                            {activeTab === 'past' && 'No past appointments yet'}
                            {activeTab === 'cancelled' && 'No cancelled appointments'}
                        </p>
                        {activeTab === 'upcoming' && (
                            <Link href="/barbers" className="text-[var(--color-primary)] font-black text-sm uppercase tracking-widest hover:underline">
                                Book Your First Session →
                            </Link>
                        )}
                    </div>
                )}
            </div>
            {/* Review Modal */}
            {reviewRes && (
                <ReviewModal
                    reservation={reviewRes}
                    onClose={() => setReviewRes(null)}
                />
            )}
            {rescheduleRes && (
                <RescheduleModal
                    reservation={rescheduleRes}
                    onClose={() => setRescheduleRes(null)}
                />
            )}
        </ClientLayout>
    );
}
