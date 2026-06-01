import React from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function Favorites({ favorites = [] }) {
    return (
        <ClientLayout>
            <Head title="My Favorite Barbers" />

            <div className="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="mb-16 text-center">
                    <h1 className="text-4xl md:text-5xl font-black text-gray-900 dark:text-white tracking-tighter">
                        My <span className="text-[var(--color-primary)]">Favorite Barbers</span>
                    </h1>
                    <p className="mt-4 text-lg text-gray-500 font-medium max-w-2xl mx-auto leading-relaxed">
                        Your curated list of top-tier grooming specialists. Quick access to book your next session.
                    </p>
                </div>

                {favorites.length > 0 ? (
                    <div className="grid grid-cols-1 gap-12 sm:grid-cols-2 lg:grid-cols-3">
                        {favorites.map((barber) => {
                            const ratingValue = Number.parseFloat(barber.reviews_avg_rating || 0);
                            const cityName = barber?.barber_shop?.location?.city;

                            return (
                                <div key={barber.id} className="group relative overflow-hidden rounded-lg border border-gray-100 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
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
                                            aria-label="Remove from favorites"
                                            className="absolute top-6 right-6 z-10 px-4 py-3 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-white hover:bg-white hover:text-red-500 transition-all duration-300 text-xs font-black uppercase tracking-widest"
                                        >
                                            Saved
                                        </button>

                                        <div className="absolute bottom-6 left-6 right-6 flex justify-between items-end transform translate-y-4 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition duration-500">
                                            <div className="bg-white/20 backdrop-blur-lg px-4 py-2 rounded-xl border border-white/20">
                                                <span className="text-white text-xs font-black uppercase tracking-widest">Favorited</span>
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

                                        <div className="flex flex-col gap-5 border-t border-gray-50 pt-8 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                                            <div className="flex flex-col">
                                                <span className="text-[10px] text-gray-400 uppercase font-black tracking-[0.2em]">Service</span>
                                                <span className="text-2xl font-black text-[var(--color-primary)] tracking-tight">$25.00</span>
                                            </div>
                                            <Link
                                                href={`/book/${barber.id}`}
                                                className="inline-flex min-h-11 items-center justify-center rounded-lg bg-[var(--color-primary)] px-6 py-3 text-center text-xs font-black uppercase tracking-widest text-white shadow-sm transition hover:bg-[#002030]"
                                            >
                                                Book Again
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                ) : (
                    <div className="bg-white dark:bg-gray-800 rounded-[3rem] p-20 text-center shadow-xl border border-gray-100 dark:border-gray-700">
                        <h2 className="text-2xl font-black text-gray-900 dark:text-white mb-4">Your Favorites list is empty</h2>
                        <p className="text-gray-500 font-medium mb-10 max-w-sm mx-auto">
                            Explore our barbers and save your favorites here for quick access next time you need to look your best.
                        </p>
                        <Link href="/barbers" className="bg-[var(--color-primary)] text-white px-10 py-4 rounded-2xl font-black text-sm uppercase tracking-widest shadow-xl hover:bg-[#002030] transition inline-block">
                            Discover Barbers
                        </Link>
                    </div>
                )}
            </div>
        </ClientLayout>
    );
}
