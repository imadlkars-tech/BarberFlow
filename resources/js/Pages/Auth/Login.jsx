import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Login() {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();
        post('/login', {
            onFinish: () => reset('password'),
        });
    };

    return (
        <div className="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-50 dark:bg-[#001520]">
            <Head title="Log in" />

            <div className="w-full sm:max-w-md mt-6 px-10 py-12 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden sm:rounded-[2rem] border border-gray-100 dark:border-gray-700">
                <div className="text-center mb-10">
                    <Link href="/" className="text-3xl font-black text-[var(--color-primary)] tracking-tighter">
                        BARBER<span className="text-[var(--color-accent)]">FLOW</span>
                    </Link>
                    <h2 className="mt-6 text-2xl font-bold text-gray-900 dark:text-white">Welcome Back</h2>
                    <p className="mt-2 text-sm text-gray-500">Sign in to manage your appointments</p>
                </div>

                <form onSubmit={submit} className="space-y-6">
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

                    <div className="flex items-center justify-between">
                        <label className="flex items-center">
                            <input
                                type="checkbox"
                                checked={data.remember}
                                onChange={(e) => setData('remember', e.target.checked)}
                                className="rounded-md border-gray-300 text-[var(--color-primary)] shadow-sm focus:ring-[var(--color-primary)]"
                            />
                            <span className="ml-2 text-sm text-gray-500">Remember me</span>
                        </label>
                    </div>

                    <div>
                        <button
                            type="submit"
                            disabled={processing}
                            className={`w-full py-5 rounded-2xl text-white font-black text-sm uppercase tracking-widest shadow-xl transition-all transform hover:scale-[1.02] active:scale-100 ${
                                processing ? 'bg-gray-400' : 'bg-[var(--color-primary)] hover:bg-[#002030]'
                            }`}
                        >
                            {processing ? 'Signing in...' : 'Sign In'}
                        </button>
                    </div>

                    <div className="text-center mt-8">
                        <p className="text-sm text-gray-500">
                            Don't have an account?{' '}
                            <Link href="/register" className="font-bold text-[var(--color-primary)] hover:underline">
                                Join now
                            </Link>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    );
}
