import React, { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';

const barberImage = 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?auto=format&fit=crop&w=1200&q=85';

function FieldError({ message }) {
    return message ? <p className="mt-1 text-xs font-bold text-red-600">{message}</p> : null;
}

function TextInput({ label, error, ...props }) {
    return (
        <div>
            <label className="mb-2 block text-[10px] font-black uppercase tracking-widest text-gray-400">{label}</label>
            <input
                {...props}
                className="w-full rounded-2xl border border-gray-200 bg-gray-50 px-5 py-4 text-sm font-bold text-gray-900 transition focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-gray-700 dark:bg-gray-900 dark:text-white"
            />
            <FieldError message={error} />
        </div>
    );
}

export default function Register() {
    const [locationStatus, setLocationStatus] = useState('');
    const { data, setData, post, processing, errors, reset } = useForm({
        role: 'client',
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        bio: '',
        experience_years: 1,
        specialties: 'Fade, Beard Trim, Classic Cut',
        portfolio_image_url: '',
        portfolio_images: [],
        instagram_url: '',
        shop_name: '',
        shop_description: '',
        contact_phone: '',
        address: '',
        city: '',
        state: '',
        zip_code: '',
        latitude: '',
        longitude: '',
    });

    const isBarber = data.role === 'barber';

    const setRole = (role) => {
        setData('role', role);
        setLocationStatus('');
    };

    const locateShop = () => {
        setLocationStatus('');

        if (!navigator.geolocation) {
            setLocationStatus('Location is not supported by this browser.');
            return;
        }

        setLocationStatus('Getting your shop location...');
        navigator.geolocation.getCurrentPosition(
            (position) => {
                setData({
                    ...data,
                    latitude: Number(position.coords.latitude).toFixed(7),
                    longitude: Number(position.coords.longitude).toFixed(7),
                });
                setLocationStatus('Location saved. Clients can find your shop nearby.');
            },
            () => setLocationStatus('Allow location access, or type latitude and longitude manually.'),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    };

    const submit = (event) => {
        event.preventDefault();
        post('/register', {
            forceFormData: true,
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <div className="min-h-screen bg-[#f5f7f8] dark:bg-gray-950">
            <Head title="Join BarberFlow" />

            <div className="grid min-h-screen lg:grid-cols-[0.9fr_1.1fr]">
                <section className="relative hidden overflow-hidden bg-gray-950 text-white lg:block">
                    <img src={barberImage} alt="BarberFlow barber workspace" className="absolute inset-0 h-full w-full object-cover opacity-45" />
                    <div className="absolute inset-0 bg-gradient-to-t from-gray-950 via-gray-950/80 to-gray-950/20"></div>
                    <div className="relative flex h-full flex-col justify-between p-12">
                        <Link href="/" className="text-3xl font-black tracking-tight">
                            BARBER<span className="text-[#c1121f]">FLOW</span>
                        </Link>
                        <div>
                            <div className="mb-5 inline-flex rounded-full border border-white/15 bg-white/10 px-4 py-2 text-[11px] font-black uppercase tracking-widest text-white/75">
                                Clients and barbers in one flow
                            </div>
                            <h1 className="text-5xl font-black tracking-tight">Show your work. Fill your chair.</h1>
                            <p className="mt-5 max-w-xl text-sm font-medium leading-7 text-white/70">
                                BarberFlow lets barbers publish their shop, services, portfolio, and location so nearby clients can discover and book them.
                            </p>
                        </div>
                    </div>
                </section>

                <section className="flex items-center justify-center px-4 py-10 sm:px-6 lg:px-10">
                    <div className="w-full max-w-3xl rounded-2xl border border-gray-100 bg-white p-6 shadow-xl dark:border-gray-800 dark:bg-gray-900 sm:p-8">
                        <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <Link href="/" className="text-2xl font-black tracking-tight text-[var(--color-primary)] dark:text-white lg:hidden">
                                    BARBER<span className="text-[var(--color-accent)]">FLOW</span>
                                </Link>
                                <h2 className="mt-3 text-3xl font-black tracking-tight text-gray-900 dark:text-white">Create your account</h2>
                                <p className="mt-1 text-sm font-medium text-gray-500">Join as a client or publish your barber shop.</p>
                            </div>
                            <Link href="/login" className="text-xs font-black uppercase tracking-widest text-[var(--color-primary)] hover:underline">
                                Sign in
                            </Link>
                        </div>

                        <form onSubmit={submit} className="space-y-7">
                            <div className="grid gap-3 sm:grid-cols-2">
                                {[
                                    ['client', 'Client', 'Book appointments and use QR check-in.'],
                                    ['barber', 'Barber', 'Publish your shop and receive clients.'],
                                ].map(([role, title, text]) => (
                                    <button
                                        key={role}
                                        type="button"
                                        onClick={() => setRole(role)}
                                        className={`rounded-2xl border p-5 text-left transition ${
                                            data.role === role
                                                ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white shadow-lg'
                                                : 'border-gray-200 bg-gray-50 text-gray-700 hover:border-gray-300 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200'
                                        }`}
                                    >
                                        <div className="text-sm font-black uppercase tracking-widest">{title}</div>
                                        <p className={`mt-2 text-xs font-medium leading-5 ${data.role === role ? 'text-white/75' : 'text-gray-500'}`}>{text}</p>
                                    </button>
                                ))}
                            </div>
                            <FieldError message={errors.role} />

                            <div className="grid gap-5 sm:grid-cols-2">
                                <TextInput label="Full name" type="text" value={data.name} onChange={(e) => setData('name', e.target.value)} error={errors.name} required />
                                <TextInput label="Email address" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} error={errors.email} required />
                                <TextInput label="Password" type="password" value={data.password} onChange={(e) => setData('password', e.target.value)} error={errors.password} required />
                                <TextInput label="Confirm password" type="password" value={data.password_confirmation} onChange={(e) => setData('password_confirmation', e.target.value)} error={errors.password_confirmation} required />
                            </div>

                            {isBarber && (
                                <div className="space-y-6 rounded-2xl border border-gray-100 bg-gray-50 p-5 dark:border-gray-800 dark:bg-gray-950">
                                    <div>
                                        <h3 className="text-xl font-black tracking-tight text-gray-900 dark:text-white">Barber profile</h3>
                                        <p className="mt-1 text-sm font-medium text-gray-500">This information appears to clients searching for nearby barbers.</p>
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <TextInput label="Shop name" type="text" value={data.shop_name} onChange={(e) => setData('shop_name', e.target.value)} error={errors.shop_name} required={isBarber} />
                                        <TextInput label="Phone" type="text" value={data.contact_phone} onChange={(e) => setData('contact_phone', e.target.value)} error={errors.contact_phone} required={isBarber} />
                                        <TextInput label="Experience years" type="number" min="0" max="60" value={data.experience_years} onChange={(e) => setData('experience_years', e.target.value)} error={errors.experience_years} required={isBarber} />
                                        <TextInput label="Specialties" type="text" value={data.specialties} onChange={(e) => setData('specialties', e.target.value)} error={errors.specialties} required={isBarber} />
                                    </div>

                                    <div>
                                        <label className="mb-2 block text-[10px] font-black uppercase tracking-widest text-gray-400">Bio and services</label>
                                        <textarea
                                            value={data.bio}
                                            onChange={(e) => setData('bio', e.target.value)}
                                            placeholder="Tell clients what you offer: fades, beard work, classic cuts, styling..."
                                            className="min-h-[110px] w-full rounded-2xl border border-gray-200 bg-white px-5 py-4 text-sm font-bold text-gray-900 transition focus:border-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                            required={isBarber}
                                        />
                                        <FieldError message={errors.bio} />
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <TextInput label="Address" type="text" value={data.address} onChange={(e) => setData('address', e.target.value)} error={errors.address} required={isBarber} />
                                        <TextInput label="City" type="text" value={data.city} onChange={(e) => setData('city', e.target.value)} error={errors.city} required={isBarber} />
                                        <TextInput label="State / region" type="text" value={data.state} onChange={(e) => setData('state', e.target.value)} error={errors.state} />
                                        <TextInput label="Zip code" type="text" value={data.zip_code} onChange={(e) => setData('zip_code', e.target.value)} error={errors.zip_code} />
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                        <TextInput label="Latitude" type="number" step="any" value={data.latitude} onChange={(e) => setData('latitude', e.target.value)} error={errors.latitude} required={isBarber} />
                                        <TextInput label="Longitude" type="number" step="any" value={data.longitude} onChange={(e) => setData('longitude', e.target.value)} error={errors.longitude} required={isBarber} />
                                        <button
                                            type="button"
                                            onClick={locateShop}
                                            className="rounded-2xl bg-gray-900 px-5 py-4 text-xs font-black uppercase tracking-widest text-white transition hover:bg-gray-800"
                                        >
                                            Use GPS
                                        </button>
                                    </div>
                                    {locationStatus && <p className="text-xs font-bold text-gray-500">{locationStatus}</p>}

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <TextInput label="Portfolio image URL" type="url" value={data.portfolio_image_url} onChange={(e) => setData('portfolio_image_url', e.target.value)} error={errors.portfolio_image_url} />
                                        <TextInput label="Instagram URL" type="url" value={data.instagram_url} onChange={(e) => setData('instagram_url', e.target.value)} error={errors.instagram_url} />
                                    </div>

                                    <div>
                                        <label className="mb-2 block text-[10px] font-black uppercase tracking-widest text-gray-400">Work photos</label>
                                        <input
                                            type="file"
                                            accept="image/png,image/jpeg,image/jpg,image/webp"
                                            multiple
                                            onChange={(event) => setData('portfolio_images', Array.from(event.target.files || []).slice(0, 6))}
                                            className="w-full rounded-2xl border border-dashed border-gray-300 bg-white px-5 py-5 text-sm font-bold text-gray-600 file:mr-4 file:rounded-xl file:border-0 file:bg-[var(--color-primary)] file:px-4 file:py-2 file:text-xs file:font-black file:uppercase file:tracking-widest file:text-white dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                        />
                                        <p className="mt-2 text-xs font-medium text-gray-500">
                                            Upload up to 6 real haircut or beard photos. JPG, PNG, or WebP, max 4MB each.
                                        </p>
                                        {data.portfolio_images?.length > 0 && (
                                            <div className="mt-3 flex flex-wrap gap-2">
                                                {data.portfolio_images.map((file) => (
                                                    <span key={`${file.name}-${file.size}`} className="rounded-full bg-white px-3 py-1.5 text-[10px] font-black uppercase tracking-widest text-gray-500 dark:bg-gray-900">
                                                        {file.name}
                                                    </span>
                                                ))}
                                            </div>
                                        )}
                                        <FieldError message={errors.portfolio_images || errors['portfolio_images.0']} />
                                    </div>
                                </div>
                            )}

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full rounded-2xl bg-[var(--color-primary)] px-6 py-5 text-sm font-black uppercase tracking-widest text-white shadow-xl transition hover:bg-[#002030] disabled:cursor-not-allowed disabled:bg-gray-400"
                            >
                                {processing ? 'Creating account...' : isBarber ? 'Create barber profile' : 'Create client account'}
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    );
}
