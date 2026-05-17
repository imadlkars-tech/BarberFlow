import React, { useEffect, useState } from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function BarberList({ barbers, filters }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [city, setCity] = useState(filters?.city || '');
    const [rating, setRating] = useState(filters?.rating || '');
    const [isLoading, setIsLoading] = useState(false);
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
        };

        router.get('/barbers', params, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch('');
        setCity('');
        setRating('');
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

                <form onSubmit={handleFilter} className="mb-12 bg-white dark:bg-gray-800 p-6 rounded-3xl shadow-lg border border-gray-100 dark:border-gray-700 flex flex-col md:flex-row gap-4">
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
                    <button type="submit" className="bg-[var(--color-primary)] hover:bg-[#002030] text-white px-8 py-3 rounded-2xl font-black text-sm uppercase tracking-widest transition shadow-md">
                        Filter
                    </button>
                </form>

                <div className="grid grid-cols-1 gap-12 sm:grid-cols-2 lg:grid-cols-3">
                    {isLoading ? (
                        <BarberCardSkeletons />
                    ) : barberData.length > 0 ? (
                        barberData.map((barber) => {
                            const ratingValue = Number.parseFloat(barber.reviews_avg_rating || 0);
                            const cityName = barber?.barber_shop?.location?.city;

                            return (
                                <div key={barber.id} className="group relative bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-all duration-500 transform hover:-translate-y-2">
                                    <div className="h-72 relative overflow-hidden">
                                        <img
                                            src={barber?.user?.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(barber?.user?.name || 'Barber')}&size=512&background=002030&color=fff`}
                                            alt={barber?.user?.name || 'Barber'}
                                            className="w-full h-full object-cover transition duration-700 group-hover:scale-110"
                                        />
                                        <div className="absolute inset-0 bg-gradient-to-t from-gray-900/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition duration-500"></div>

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
                                            </div>
                                        </div>
                                        <p className="text-sm text-gray-500 font-medium leading-relaxed mb-10 line-clamp-2">
                                            {barber.bio || 'Expert in precision cuts, modern fades, and luxury beard grooming services.'}
                                        </p>

                                        <div className="flex items-center justify-between pt-8 border-t border-gray-50 dark:border-gray-700">
                                            <div className="flex flex-col">
                                                <span className="text-[10px] text-gray-400 uppercase font-black tracking-[0.2em]">Full Cut</span>
                                                <span className="text-2xl font-black text-[var(--color-primary)] tracking-tight">$25.00</span>
                                            </div>
                                            <Link
                                                href={`/book/${barber.id}`}
                                                className="bg-[var(--color-primary)] hover:bg-[#002030] text-white px-8 py-4 rounded-2xl font-black text-sm uppercase tracking-widest transition shadow-xl transform active:scale-95"
                                            >
                                                Book Now
                                            </Link>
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
