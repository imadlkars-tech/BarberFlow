import React from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function BarberList({ barbers = [] }) {
    return (
        <ClientLayout>
            <Head title="Choose Your Barber" />
            
            <div className="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="mb-16 text-center">
                    <h1 className="text-4xl md:text-5xl font-black text-gray-900 dark:text-white tracking-tighter">Meet our <span className="text-[var(--color-primary)]">Master Barbers</span></h1>
                    <p className="mt-4 text-lg text-gray-500 font-medium max-w-2xl mx-auto leading-relaxed">Each of our barbers is a specialist in classic and modern grooming techniques, dedicated to providing the ultimate experience.</p>
                </div>

                <div className="grid grid-cols-1 gap-12 sm:grid-cols-2 lg:grid-cols-3">
                    {barbers?.map((barber) => (
                        <div key={barber.id} className="group relative bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-all duration-500 transform hover:-translate-y-2">
                            <div className="h-72 relative overflow-hidden">
                                <img 
                                    src={`https://ui-avatars.com/api/?name=${encodeURIComponent(barber?.user?.name || 'Barber')}&size=512&background=002030&color=fff`} 
                                    alt={barber?.user?.name || 'Barber'} 
                                    className="w-full h-full object-cover transition duration-700 group-hover:scale-110"
                                />
                                <div className="absolute inset-0 bg-gradient-to-t from-gray-900/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition duration-500"></div>
                                
                                <button 
                                    onClick={(e) => {
                                        e.preventDefault();
                                        router.post(`/barbers/${barber.id}/favorite`, {}, { preserveScroll: true });
                                    }}
                                    className="absolute top-6 right-6 z-10 p-3 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-white hover:bg-white hover:text-red-500 transition-all duration-300"
                                >
                                    <span className="text-xl">{barber.is_favorited ? '❤️' : '🤍'}</span>
                                </button>

                                <div className="absolute bottom-6 left-6 right-6 flex justify-between items-end transform translate-y-4 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition duration-500">
                                    <div className="bg-white/20 backdrop-blur-lg px-4 py-2 rounded-xl border border-white/20">
                                        <span className="text-white text-xs font-black uppercase tracking-widest">Master Level</span>
                                    </div>
                                </div>
                            </div>
                            <div className="p-10">
                                <div className="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 className="text-2xl font-black text-gray-900 dark:text-white tracking-tight leading-none mb-2">{barber?.user?.name || 'Barber'}</h3>
                                        <div className="flex items-center space-x-1">
                                            {[...Array(5)].map((_, i) => (
                                                <span key={i} className="text-yellow-400 text-xs">★</span>
                                            ))}
                                            <span className="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-2">5.0 (48 reviews)</span>
                                        </div>
                                    </div>
                                </div>
                                <p className="text-sm text-gray-500 font-medium leading-relaxed mb-10 line-clamp-2">{barber.bio || 'Expert in precision cuts, modern fades, and luxury beard grooming services.'}</p>
                                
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
                    ))}
                </div>
            </div>
        </ClientLayout>
    );
}
