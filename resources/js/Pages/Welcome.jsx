import React from 'react';
import { Head, Link } from '@inertiajs/react';

const heroImage = 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=1800&q=85';
const shopImage = 'https://images.unsplash.com/photo-1521590832167-7bcbfaa6381f?auto=format&fit=crop&w=1200&q=85';

export default function Welcome() {
    return (
        <div className="min-h-screen bg-[#f5f7f8] text-gray-950">
            <Head title="BarberFlow" />

            <header className="fixed inset-x-0 top-0 z-50 border-b border-white/10 bg-gray-950/80 backdrop-blur">
                <div className="mx-auto flex h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <Link href="/" className="text-2xl font-black tracking-tight text-white">
                        BARBER<span className="text-[#c1121f]">FLOW</span>
                    </Link>
                    <nav className="hidden items-center gap-8 text-xs font-black uppercase tracking-widest text-white/60 sm:flex">
                        <a href="#how" className="transition hover:text-white">How it works</a>
                        <a href="#quality" className="transition hover:text-white">Quality</a>
                    </nav>
                    <div className="flex items-center gap-3">
                        <Link href="/login" className="rounded-2xl px-5 py-3 text-xs font-black uppercase tracking-widest text-white/75 transition hover:text-white">
                            Login
                        </Link>
                        <Link href="/register" className="rounded-2xl bg-white px-5 py-3 text-xs font-black uppercase tracking-widest text-gray-950 shadow-lg transition hover:bg-gray-100">
                            Join
                        </Link>
                    </div>
                </div>
            </header>

            <main>
                <section className="relative min-h-[680px] overflow-hidden bg-gray-950 text-white">
                    <img src={heroImage} alt="BarberFlow professional haircut" className="absolute inset-0 h-full w-full object-cover opacity-45" />
                    <div className="absolute inset-0 bg-gradient-to-r from-gray-950 via-gray-950/85 to-gray-950/25"></div>
                    <div className="relative mx-auto grid min-h-[680px] max-w-7xl content-end px-4 pb-16 pt-28 sm:px-6 lg:px-8">
                        <div className="max-w-3xl">
                            <div className="mb-5 inline-flex rounded-full border border-white/15 bg-white/10 px-4 py-2 text-[11px] font-black uppercase tracking-widest text-white/75">
                                Barber appointments, maps, and QR check-in
                            </div>
                            <h1 className="text-5xl font-black tracking-tight sm:text-7xl">
                                BarberFlow
                            </h1>
                            <p className="mt-6 max-w-2xl text-lg font-medium leading-8 text-white/75">
                                A clean booking experience for clients and barbers: choose a professional, open Google Maps directions, reserve a real slot, and check in with a QR code.
                            </p>
                            <div className="mt-9 flex flex-col gap-3 sm:flex-row">
                                <Link href="/register" className="inline-flex justify-center rounded-2xl bg-white px-8 py-4 text-sm font-black uppercase tracking-widest text-gray-950 transition hover:bg-gray-100">
                                    Create account
                                </Link>
                                <Link href="/login" className="inline-flex justify-center rounded-2xl border border-white/20 bg-white/10 px-8 py-4 text-sm font-black uppercase tracking-widest text-white backdrop-blur transition hover:bg-white/15">
                                    Sign in
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="how" className="mx-auto grid max-w-7xl gap-6 px-4 py-12 sm:px-6 lg:grid-cols-3 lg:px-8">
                    {[
                        ['Find the right barber', 'Search by city, rating, and nearby location with real shop data.'],
                        ['Book protected slots', 'Reserved times are blocked and shown clearly before another client can book them.'],
                        ['Arrive with confidence', 'Open Google Maps directions and let the barber scan your QR check-in.'],
                    ].map(([title, text]) => (
                        <article key={title} className="rounded-2xl border border-gray-100 bg-white p-7 shadow-sm">
                            <h2 className="text-xl font-black tracking-tight">{title}</h2>
                            <p className="mt-3 text-sm font-medium leading-7 text-gray-500">{text}</p>
                        </article>
                    ))}
                </section>

                <section id="quality" className="mx-auto grid max-w-7xl gap-8 px-4 pb-16 sm:px-6 lg:grid-cols-[420px_1fr] lg:px-8">
                    <img src={shopImage} alt="Modern barbershop interior" className="h-full min-h-[360px] w-full rounded-2xl object-cover shadow-sm" />
                    <div className="rounded-2xl bg-[#001825] p-8 text-white shadow-sm sm:p-10">
                        <div className="text-[10px] font-black uppercase tracking-widest text-white/45">Built for daily work</div>
                        <h2 className="mt-4 text-3xl font-black tracking-tight sm:text-4xl">
                            A practical flow for real appointments.
                        </h2>
                        <p className="mt-5 max-w-2xl text-sm font-medium leading-7 text-white/65">
                            BarberFlow keeps the important pieces close together: booking, payment, route directions, check-in, notifications, and barber schedules. The interface is quiet, fast to scan, and focused on getting clients into the chair.
                        </p>
                        <div className="mt-8 grid gap-4 sm:grid-cols-3">
                            {['Google Maps', 'QR check-in', 'Live availability'].map((item) => (
                                <div key={item} className="rounded-2xl border border-white/10 bg-white/10 p-4 text-sm font-black">
                                    {item}
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
            </main>
        </div>
    );
}
