import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/register', {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <div className="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-50 dark:bg-[#001520]">
            <Head title="Register" />

            <div className="w-full sm:max-w-md mt-6 px-10 py-12 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden sm:rounded-[2rem] border border-gray-100 dark:border-gray-700">
                <div className="text-center mb-10">
                    <Link href="/" className="text-3xl font-black text-[var(--color-primary)] tracking-tighter">
                        BARBER<span className="text-[var(--color-accent)]">FLOW</span>
                    </Link>
                    <h2 className="mt-6 text-2xl font-bold text-gray-900 dark:text-white">Create Account</h2>
                    <p className="mt-2 text-sm text-gray-500">Join the best barbershop network</p>
                </div>

                <form onSubmit={submit} className="space-y-5">
                    <div>
                        <label className="block text-xs font-black text-gray-400 uppercase tracking-widest mb-2">Full Name</label>
                        <input
                            type="text"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            className="w-full px-5 py-4 rounded-2xl bg-gray-50 dark:bg-gray-900 border-none focus:ring-2 focus:ring-[var(--color-primary)] transition text-sm dark:text-white"
                            required
                        />
                        {errors.name && <p className="mt-1 text-xs text-red-600 font-bold uppercase">{errors.name}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-black text-gray-400 uppercase tracking-widest mb-2">Email Address</label>
                        <input
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            className="w-full px-5 py-4 rounded-2xl bg-gray-50 dark:bg-gray-900 border-none focus:ring-2 focus:ring-[var(--color-primary)] transition text-sm dark:text-white"
                            required
                        />
                        {errors.email && <p className="mt-1 text-xs text-red-600 font-bold uppercase">{errors.email}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-black text-gray-400 uppercase tracking-widest mb-2">Password</label>
                        <input
                            type="password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            className="w-full px-5 py-4 rounded-2xl bg-gray-50 dark:bg-gray-900 border-none focus:ring-2 focus:ring-[var(--color-primary)] transition text-sm dark:text-white"
                            required
                        />
                        {errors.password && <p className="mt-1 text-xs text-red-600 font-bold uppercase">{errors.password}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-black text-gray-400 uppercase tracking-widest mb-2">Confirm Password</label>
                        <input
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            className="w-full px-5 py-4 rounded-2xl bg-gray-50 dark:bg-gray-900 border-none focus:ring-2 focus:ring-[var(--color-primary)] transition text-sm dark:text-white"
                            required
                        />
                        {errors.password_confirmation && <p className="mt-1 text-xs text-red-600 font-bold uppercase">{errors.password_confirmation}</p>}
                    </div>

                    <div className="pt-4">
                        <button
                            type="submit"
                            disabled={processing}
                            className={`w-full py-5 rounded-2xl text-white font-black text-sm uppercase tracking-widest shadow-xl transition-all transform hover:scale-[1.02] active:scale-100 ${
                                processing ? 'bg-gray-400' : 'bg-[var(--color-primary)] hover:bg-[#002030]'
                            }`}
                        >
                            {processing ? 'Creating account...' : 'Join Now'}
                        </button>
                    </div>

                    <div className="text-center mt-8">
                        <p className="text-sm text-gray-500">
                            Already have an account?{' '}
                            <Link href="/login" className="font-bold text-[var(--color-primary)] hover:underline">
                                Sign in
                            </Link>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    );
}
