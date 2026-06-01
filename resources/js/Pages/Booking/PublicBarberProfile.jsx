import React, { useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import ClientLayout from '../../Layouts/ClientLayout';

const fallbackPortfolio = [
    'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1621605815971-fbc98d665033?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1517832606299-7ae9b720a186?auto=format&fit=crop&w=900&q=80',
];

function Stars({ value = 0 }) {
    return (
        <div className="flex items-center gap-1" aria-label={`${value} out of 5 stars`}>
            {[1, 2, 3, 4, 5].map((star) => (
                <span key={star} className={star <= Math.round(value) ? 'text-yellow-400' : 'text-gray-300'}>*</span>
            ))}
        </div>
    );
}

function googleDirectionsUrl(location) {
    const hasCoordinates = location?.latitude && location?.longitude;
    const destination = hasCoordinates
        ? `${location.latitude},${location.longitude}`
        : [location?.address, location?.city, location?.state].filter(Boolean).join(', ');

    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}&travelmode=driving`;
}

export default function PublicBarberProfile({ barber, reviews = [], availableDates = [] }) {
    const [sort, setSort] = useState('recent');
    const name = barber?.user?.name || 'Barber';
    const city = barber?.barber_shop?.location?.city;
    const location = barber?.barber_shop?.location;
    const shopName = barber?.barber_shop?.name;
    const rating = Number.parseFloat(barber?.reviews_avg_rating || barber?.average_rating || 0);
    const portfolio = barber?.portfolio_images?.length ? barber.portfolio_images : fallbackPortfolio;
    const specialties = barber?.specialties?.length ? barber.specialties : ['Fade', 'Classic Cut', 'Beard Trim'];

    const sortedReviews = useMemo(() => {
        return [...reviews].sort((a, b) => {
            if (sort === 'highest') return Number(b.rating) - Number(a.rating);
            if (sort === 'verified') return Number(b.verified) - Number(a.verified);
            return new Date(b.created_at || 0) - new Date(a.created_at || 0);
        });
    }, [reviews, sort]);

    const nextOpenDay = availableDates.find((date) => date.slots?.length > 0);

    return (
        <ClientLayout>
            <Head title={`${name} Barber Profile`} />

            <div className="bg-white dark:bg-gray-950">
                <section className="relative overflow-hidden bg-gray-950 text-white">
                    <img
                        src={portfolio[0]}
                        alt={`${name} portfolio work`}
                        className="absolute inset-0 h-full w-full object-cover opacity-40"
                    />
                    <div className="absolute inset-0 bg-gradient-to-r from-gray-950 via-gray-950/80 to-gray-950/20"></div>
                    <div className="relative mx-auto grid min-h-[560px] max-w-7xl content-end px-4 py-12 sm:px-6 lg:px-8">
                        <div className="max-w-3xl pb-4">
                            <div className="mb-5 flex flex-wrap items-center gap-3">
                                <span className="rounded-full bg-white/10 px-4 py-2 text-[11px] font-black uppercase tracking-widest text-white backdrop-blur">
                                    {city || 'Morocco'} barber
                                </span>
                                {shopName && (
                                    <span className="rounded-full border border-white/20 px-4 py-2 text-[11px] font-black uppercase tracking-widest text-white/80">
                                        {shopName}
                                    </span>
                                )}
                            </div>
                            <h1 className="text-5xl font-black tracking-tight sm:text-6xl">{name}</h1>
                            <p className="mt-5 max-w-2xl text-base font-medium leading-8 text-white/75 sm:text-lg">
                                {barber?.bio || 'Precision cuts, beard detailing, and appointment-first service for clients who want a clean, reliable grooming experience.'}
                            </p>
                            <div className="mt-8 flex flex-col gap-4 sm:flex-row sm:items-center">
                                <Link
                                    href={`/book/${barber.id}`}
                                    className="inline-flex justify-center rounded-2xl bg-white px-8 py-4 text-sm font-black uppercase tracking-widest text-gray-950 shadow-xl transition hover:bg-gray-100"
                                >
                                    Book appointment
                                </Link>
                                <div className="flex items-center gap-3 text-sm font-bold text-white/80">
                                    <Stars value={rating} />
                                    <span>{rating > 0 ? rating.toFixed(1) : 'New'} rating</span>
                                    <span className="text-white/40">|</span>
                                    <span>{barber?.reviews_count || reviews.length} reviews</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section className="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-[1fr_360px] lg:px-8">
                    <div className="space-y-12">
                        <div>
                            <div className="mb-5 flex items-end justify-between gap-4">
                                <div>
                                    <h2 className="text-2xl font-black tracking-tight text-gray-900 dark:text-white">Portfolio</h2>
                                    <p className="mt-1 text-sm font-medium text-gray-500">Recent styles and finished cuts.</p>
                                </div>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-3">
                                {portfolio.slice(0, 6).map((image, index) => (
                                    <img
                                        key={`${image}-${index}`}
                                        src={image}
                                        alt={`${name} portfolio ${index + 1}`}
                                        className="aspect-[4/5] w-full rounded-2xl object-cover shadow-lg"
                                    />
                                ))}
                            </div>
                        </div>

                        <div>
                            <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 className="text-2xl font-black tracking-tight text-gray-900 dark:text-white">Reviews</h2>
                                    <p className="mt-1 text-sm font-medium text-gray-500">Verified bookings are marked clearly.</p>
                                </div>
                                <select
                                    value={sort}
                                    onChange={(event) => setSort(event.target.value)}
                                    className="rounded-2xl border-gray-200 bg-white text-sm font-bold text-gray-700 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                >
                                    <option value="recent">Most recent</option>
                                    <option value="highest">Highest rated</option>
                                    <option value="verified">Verified first</option>
                                </select>
                            </div>

                            <div className="space-y-4">
                                {sortedReviews.length > 0 ? sortedReviews.map((review) => (
                                    <article key={review.id} className="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                                        <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div className="flex items-center gap-4">
                                                <img
                                                    src={review.user?.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(review.user?.name || 'Client')}&size=128&background=002030&color=fff`}
                                                    alt={review.user?.name || 'Client'}
                                                    className="h-12 w-12 rounded-2xl object-cover"
                                                />
                                                <div>
                                                    <div className="font-black text-gray-900 dark:text-white">{review.user?.name || 'Client'}</div>
                                                    <div className="mt-1 flex items-center gap-3">
                                                        <Stars value={review.rating} />
                                                        {review.verified && (
                                                            <span className="rounded-full bg-green-50 px-3 py-1 text-[10px] font-black uppercase tracking-widest text-green-700 dark:bg-green-900/30 dark:text-green-300">
                                                                Verified booking
                                                            </span>
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        {review.comment && (
                                            <p className="mt-5 text-sm font-medium leading-7 text-gray-600 dark:text-gray-300">{review.comment}</p>
                                        )}
                                        {review.photo_url && (
                                            <img src={review.photo_url} alt="Review result" className="mt-5 h-48 w-full rounded-2xl object-cover sm:w-72" />
                                        )}
                                        {review.barber_reply && (
                                            <div className="mt-5 rounded-2xl bg-gray-50 p-5 dark:bg-gray-950">
                                                <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">Barber reply</div>
                                                <p className="mt-2 text-sm font-medium text-gray-600 dark:text-gray-300">{review.barber_reply}</p>
                                            </div>
                                        )}
                                    </article>
                                )) : (
                                    <div className="rounded-2xl border border-gray-100 bg-gray-50 p-8 text-center dark:border-gray-800 dark:bg-gray-900">
                                        <p className="text-sm font-bold text-gray-500">No reviews yet.</p>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    <aside className="h-fit rounded-2xl border border-gray-100 bg-gray-50 p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <img
                            src={barber?.user?.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&size=256&background=002030&color=fff`}
                            alt={name}
                            className="h-24 w-24 rounded-3xl object-cover shadow-lg"
                        />
                        <h3 className="mt-5 text-xl font-black text-gray-900 dark:text-white">{name}</h3>
                        <p className="mt-1 text-sm font-bold text-gray-500">{barber?.experience_years || 1}+ years experience</p>

                        <div className="mt-6 flex flex-wrap gap-2">
                            {specialties.map((specialty) => (
                                <span key={specialty} className="rounded-full bg-white px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-600 shadow-sm dark:bg-gray-950 dark:text-gray-300">
                                    {specialty}
                                </span>
                            ))}
                        </div>

                        <div className="mt-8 rounded-2xl bg-white p-5 dark:bg-gray-950">
                            <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">Next available</div>
                            <div className="mt-2 text-sm font-black text-gray-900 dark:text-white">
                                {nextOpenDay ? `${nextOpenDay.label} at ${nextOpenDay.slots[0]}` : 'No slots this week'}
                            </div>
                        </div>

                        {location && (
                            <div className="mt-4 rounded-2xl bg-white p-5 dark:bg-gray-950">
                                <div className="text-[10px] font-black uppercase tracking-widest text-gray-400">Shop location</div>
                                <div className="mt-2 text-sm font-black text-gray-900 dark:text-white">
                                    {shopName || 'Barber shop'}
                                </div>
                                <p className="mt-1 text-xs font-bold leading-6 text-gray-500">
                                    {location.address}, {location.city}
                                </p>
                                <a
                                    href={googleDirectionsUrl(location)}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="mt-4 inline-flex w-full justify-center rounded-2xl bg-emerald-600 px-4 py-3 text-[10px] font-black uppercase tracking-widest text-white transition hover:bg-emerald-700"
                                >
                                    Open in Google Maps
                                </a>
                            </div>
                        )}

                        <Link
                            href={`/book/${barber.id}`}
                            className="mt-6 flex w-full justify-center rounded-2xl bg-[var(--color-primary)] px-6 py-4 text-sm font-black uppercase tracking-widest text-white shadow-xl transition hover:bg-[#002030]"
                        >
                            Book now
                        </Link>
                    </aside>
                </section>
            </div>
        </ClientLayout>
    );
}
