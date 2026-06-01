import React, { useEffect, useState } from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link, router } from '@inertiajs/react';

function googleDirectionsUrl(location) {
    const hasCoordinates = location?.latitude && location?.longitude;
    const destination = hasCoordinates
        ? `${location.latitude},${location.longitude}`
        : [location?.address, location?.city, location?.state].filter(Boolean).join(', ');

    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}&travelmode=driving`;
}

export default function BarberList({ barbers, filters }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [city, setCity] = useState(filters?.city || '');
    const [rating, setRating] = useState(filters?.rating || '');
    const [isLoading, setIsLoading] = useState(false);
    const [locationError, setLocationError] = useState('');
    const [isLocating, setIsLocating] = useState(false);
    const [coords, setCoords] = useState({
        latitude: filters?.latitude || '',
        longitude: filters?.longitude || '',
    });
    const barberData = barbers?.data || [];

    useEffect(() => {
        const stopStart = router.on('start', (event) => {
            const url = String(event.detail.visit.url || '');

            if (url.includes('/barbers')) {
                setIsLoading(true);
            }
        });

        const stopFinish = router.on('finish', () => setIsLoading(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    const handleFilter = (e) => {
        e.preventDefault();

        const params = {
            ...(search.trim() ? { search: search.trim() } : {}),
            ...(city.trim() ? { city: city.trim() } : {}),
            ...(rating ? { rating } : {}),
            ...(coords.latitude && coords.longitude ? { latitude: coords.latitude, longitude: coords.longitude } : {}),
        };

        router.get('/barbers', params, { preserveState: true, preserveScroll: true });
    };

    const locateNearby = () => {
        setLocationError('');

        if (!navigator.geolocation) {
            setLocationError('Location is not supported by this browser.');
            return;
        }

        setIsLocating(true);
        navigator.geolocation.getCurrentPosition(
            (position) => {
                const nextCoords = {
                    latitude: Number(position.coords.latitude).toFixed(6),
                    longitude: Number(position.coords.longitude).toFixed(6),
                };

                setCoords(nextCoords);
                router.get('/barbers', {
                    ...(search.trim() ? { search: search.trim() } : {}),
                    ...(city.trim() ? { city: city.trim() } : {}),
                    ...(rating ? { rating } : {}),
                    ...nextCoords,
                }, {
                    preserveState: true,
                    preserveScroll: true,
                    onFinish: () => setIsLocating(false),
                });
            },
            () => {
                setIsLocating(false);
                setLocationError('Allow location access to sort barbers near you.');
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    };

    const resetFilters = () => {
        setSearch('');
        setCity('');
        setRating('');
        setCoords({ latitude: '', longitude: '' });
        setLocationError('');
        router.get('/barbers', {}, { preserveScroll: true });
    };

    return (
        <ClientLayout>
            <Head title="Choose Your Barber" />

            <div className="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="mb-12 text-center">
                    <h1 className="text-4xl md:text-5xl font-black text-gray-900 dark:text-white tracking-tighter">
                        Meet our <span className="text-[var(--color-primary)]">Master Barbers</span>
                    </h1>
                    <p className="mt-4 text-lg text-gray-500 font-medium max-w-2xl mx-auto leading-relaxed">
                        Each of our barbers is a specialist in classic and modern grooming techniques, dedicated to providing the ultimate experience.
                    </p>
                </div>

                <form onSubmit={handleFilter} className="mb-12 flex flex-col gap-4 rounded-lg border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:flex-row">
                    <div className="flex-1">
                        <label className="sr-only" htmlFor="barber-search">Search</label>
                        <input
                            id="barber-search"
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search barbers..."
                            className="w-full rounded-2xl border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)]"
                        />
                    </div>
                    <div className="flex-1">
                        <label className="sr-only" htmlFor="barber-city">City</label>
                        <input
                            id="barber-city"
                            type="text"
                            value={city}
                            onChange={(e) => setCity(e.target.value)}
                            placeholder="Filter by city..."
                            className="w-full rounded-2xl border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)]"
                        />
                    </div>
                    <div className="md:w-48">
                        <label className="sr-only" htmlFor="barber-rating">Rating</label>
                        <select
                            id="barber-rating"
                            value={rating}
                            onChange={(e) => setRating(e.target.value)}
                            className="w-full rounded-2xl border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)]"
                        >
                            <option value="">Any Rating</option>
                            <option value="3">3+ Stars</option>
                            <option value="4">4+ Stars</option>
                            <option value="4.5">4.5+ Stars</option>
                        </select>
                    </div>
                    <button type="submit" className="min-h-11 rounded-lg bg-[var(--color-primary)] px-6 py-3 text-sm font-black uppercase tracking-widest text-white shadow-sm transition hover:bg-[#002030]">
                        Filter
                    </button>
                    <button
                        type="button"
                        onClick={locateNearby}
                        disabled={isLocating}
                        className={`min-h-11 rounded-lg px-6 py-3 text-sm font-black uppercase tracking-widest shadow-sm transition ${
                            coords.latitude && coords.longitude
                                ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                                : 'bg-gray-900 text-white hover:bg-gray-800 disabled:bg-gray-300'
                        }`}
                    >
                        {isLocating ? 'Locating...' : 'Near me'}
                    </button>
                </form>
                {locationError && (
                    <div className="-mt-8 mb-8 rounded-2xl border border-red-100 bg-red-50 px-5 py-3 text-xs font-bold text-red-700 dark:border-red-900/40 dark:bg-red-950/30 dark:text-red-300">
                        {locationError}
                    </div>
                )}

                <div className="grid grid-cols-1 gap-12 sm:grid-cols-2 lg:grid-cols-3">
                    {isLoading ? (
                        <BarberCardSkeletons />
                    ) : barberData.length > 0 ? (
                        barberData.map((barber) => {
                            const ratingValue = Number.parseFloat(barber.reviews_avg_rating || 0);
                            const cityName = barber?.barber_shop?.location?.city;
                            const location = barber?.barber_shop?.location;
                            const distance = Number.parseFloat(barber.distance_km);
                            const workImage = barber?.portfolio_images?.[0] || barber?.user?.avatar_url;

                            return (
                                <div key={barber.id} className="group relative overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                                    <div className="h-72 relative overflow-hidden">
                                        <img
                                            src={workImage || `https://ui-avatars.com/api/?name=${encodeURIComponent(barber?.user?.name || 'Barber')}&size=512&background=002030&color=fff`}
                                            alt={`${barber?.user?.name || 'Barber'} finished haircut`}
                                            className="w-full h-full object-cover transition duration-700 group-hover:scale-110"
                                        />
                                        <div className="absolute inset-0 bg-gradient-to-t from-gray-900/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition duration-500"></div>
                                        {barber?.user?.avatar_url && (
                                            <img
                                                src={barber.user.avatar_url}
                                                alt={barber?.user?.name || 'Barber'}
                                                className="absolute left-6 top-6 h-14 w-14 rounded-2xl border-2 border-white object-cover shadow-xl"
                                            />
                                        )}

                                        <button
                                            type="button"
                                            onClick={(e) => {
                                                e.preventDefault();
                                                router.post(`/barbers/${barber.id}/favorite`, {}, { preserveScroll: true });
                                            }}
                                            aria-label={barber.is_favorited ? 'Remove from favorites' : 'Add to favorites'}
                                            className="absolute top-6 right-6 z-10 px-4 py-3 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-white hover:bg-white hover:text-red-500 transition-all duration-300 text-xs font-black uppercase tracking-widest"
                                        >
                                            {barber.is_favorited ? 'Saved' : 'Save'}
                                        </button>

                                        <div className="absolute bottom-6 left-6 right-6 flex justify-between items-end transform translate-y-4 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition duration-500">
                                            <div className="bg-white/20 backdrop-blur-lg px-4 py-2 rounded-xl border border-white/20">
                                                <span className="text-white text-xs font-black uppercase tracking-widest">{cityName || 'Master Level'}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="p-10">
                                        <div className="flex justify-between items-start mb-4">
                                            <div>
                                                <h3 className="text-2xl font-black text-gray-900 dark:text-white tracking-tight leading-none mb-2">{barber?.user?.name || 'Barber'}</h3>
                                                <div className="flex items-center space-x-1">
                                                    {[...Array(5)].map((_, i) => (
                                                        <span key={i} className={`${i < Math.floor(ratingValue) ? 'text-yellow-400' : 'text-gray-300'} text-xs`}>*</span>
                                                    ))}
                                                    <span className="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">
                                                        {ratingValue > 0 ? ratingValue.toFixed(1) : 'No rating'}
                                                        {barber.reviews_count > 0 ? ` (${barber.reviews_count} reviews)` : ''}
                                                    </span>
                                                </div>
                                                {cityName && (
                                                    <p className="mt-2 text-[10px] font-black text-gray-400 uppercase tracking-widest">{cityName}</p>
                                                )}
                                                {Number.isFinite(distance) && (
                                                    <p className="mt-2 text-[10px] font-black text-emerald-600 uppercase tracking-widest">{distance.toFixed(1)} km away</p>
                                                )}
                                            </div>
                                        </div>
                                        <p className="text-sm text-gray-500 font-medium leading-relaxed mb-10 line-clamp-2">
                                            {barber.bio || 'Expert in precision cuts, modern fades, and luxury beard grooming services.'}
                                        </p>

                                        <div className="flex flex-col gap-5 border-t border-gray-50 pt-8 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                                            <div className="flex flex-col">
                                                <span className="text-[10px] text-gray-400 uppercase font-black tracking-[0.2em]">Full Cut</span>
                                                <span className="text-2xl font-black text-[var(--color-primary)] tracking-tight">80 MAD</span>
                                            </div>
                                            <div className="flex w-full flex-wrap gap-2 sm:w-auto sm:justify-end">
                                                <Link
                                                    href={barber.public_profile_url || `/barbers/${barber.slug || barber.id}`}
                                                    className="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-gray-200 px-3 py-3 text-center text-[10px] font-black uppercase tracking-widest text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 sm:flex-none"
                                                >
                                                    Profile
                                                </Link>
                                                <Link
                                                    href={`/book/${barber.id}`}
                                                    className="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-[var(--color-primary)] px-3 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white shadow-sm transition hover:bg-[#002030] sm:flex-none"
                                                >
                                                    Book
                                                </Link>
                                                {location && (
                                                    <a
                                                        href={googleDirectionsUrl(location)}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-emerald-600 px-3 py-3 text-center text-[10px] font-black uppercase tracking-widest text-white transition hover:bg-emerald-700 sm:flex-none"
                                                    >
                                                        Maps
                                                    </a>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            );
                        })
                    ) : (
                        <div className="col-span-1 sm:col-span-2 lg:col-span-3 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-3xl text-center py-20 px-6 shadow-lg">
                            <h2 className="text-2xl font-black text-gray-900 dark:text-white mb-3">No barbers found</h2>
                            <p className="text-gray-500 font-medium max-w-md mx-auto">
                                Try clearing your search, city, or rating filters to see all available barbers.
                            </p>
                            <button onClick={resetFilters} className="mt-8 bg-[var(--color-primary)] hover:bg-[#002030] text-white px-8 py-3 rounded-2xl font-black text-sm uppercase tracking-widest transition shadow-md">
                                Reset filters
                            </button>
                        </div>
                    )}
                </div>

                {barbers?.links && barberData.length > 0 && !isLoading && (
                    <div className="mt-16 flex justify-center space-x-2">
                        {barbers.links.map((link, index) => (
                            link.url ? (
                                <Link
                                    key={index}
                                    href={link.url}
                                    preserveScroll
                                    className={`px-4 py-2 rounded-xl text-sm font-bold transition-all ${link.active ? 'bg-[var(--color-primary)] text-white shadow-lg' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50 border border-gray-200 dark:border-gray-700'}`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ) : (
                                <span
                                    key={index}
                                    className="px-4 py-2 rounded-xl text-sm font-bold bg-white dark:bg-gray-800 text-gray-400 border border-gray-200 dark:border-gray-700 opacity-50 cursor-not-allowed"
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            )
                        ))}
                    </div>
                )}
            </div>
        </ClientLayout>
    );
}

function BarberCardSkeletons() {
    return [...Array(6)].map((_, index) => (
        <div key={index} className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
            <div className="h-72 bg-gray-100 dark:bg-gray-700 animate-pulse"></div>
            <div className="p-10">
                <div className="h-7 w-2/3 bg-gray-100 dark:bg-gray-700 rounded-xl animate-pulse mb-4"></div>
                <div className="flex items-center space-x-2 mb-6">
                    {[...Array(5)].map((_, starIndex) => (
                        <div key={starIndex} className="h-3 w-3 bg-gray-100 dark:bg-gray-700 rounded-full animate-pulse"></div>
                    ))}
                    <div className="h-3 w-20 bg-gray-100 dark:bg-gray-700 rounded-full animate-pulse"></div>
                </div>
                <div className="space-y-3 mb-10">
                    <div className="h-4 w-full bg-gray-100 dark:bg-gray-700 rounded-full animate-pulse"></div>
                    <div className="h-4 w-4/5 bg-gray-100 dark:bg-gray-700 rounded-full animate-pulse"></div>
                </div>
                <div className="flex items-center justify-between pt-8 border-t border-gray-50 dark:border-gray-700">
                    <div>
                        <div className="h-3 w-16 bg-gray-100 dark:bg-gray-700 rounded-full animate-pulse mb-3"></div>
                        <div className="h-7 w-20 bg-gray-100 dark:bg-gray-700 rounded-xl animate-pulse"></div>
                    </div>
                    <div className="h-12 w-28 bg-gray-100 dark:bg-gray-700 rounded-2xl animate-pulse"></div>
                </div>
            </div>
        </div>
    ));
}
