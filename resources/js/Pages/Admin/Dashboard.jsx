import React from 'react';
import AdminLayout from '../../Layouts/AdminLayout';
import { Head, Link, usePage } from '@inertiajs/react';

export default function AdminDashboard({ stats }) {
    const { auth } = usePage().props || {};
    const admin = auth?.user;

    return (
        <AdminLayout>
            <Head title="System Overview" />
            
            <div className="py-8">
                <div className="mb-12">
                    <h1 className="text-4xl font-black text-gray-900 dark:text-white tracking-tighter">System <span className="text-[var(--color-primary)]">Overview</span></h1>
                    <p className="text-gray-500 font-medium mt-2">Global metrics and platform health for BarberFlow SaaS.</p>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-12">
                    {[
                        { label: 'Total Platform Users', value: stats?.totalUsers || 0, color: 'border-blue-500', icon: '👤' },
                        { label: 'Platform Reservations', value: stats?.totalReservations || 0, color: 'border-indigo-500', icon: '📅' },
                        { label: 'Total Revenue', value: `$${parseFloat(stats?.totalRevenue || 0).toFixed(2)}`, color: 'border-green-500', icon: '💰' },
                        { label: 'Monthly Revenue', value: `$${parseFloat(stats?.monthlyRevenue || 0).toFixed(2)}`, color: 'border-purple-500', icon: '💹' },
                    ].map((stat) => (
                        <div key={stat.label} className={`bg-white dark:bg-gray-800 rounded-[2rem] shadow-xl p-8 border-l-[12px] ${stat.color} hover:scale-105 transition duration-500`}>
                            <div className="flex justify-between items-start mb-4">
                                <span className="text-2xl">{stat.icon}</span>
                            </div>
                            <h3 className="text-xs font-black text-gray-400 uppercase tracking-widest">{stat.label}</h3>
                            <p className="text-3xl font-black text-gray-900 dark:text-white mt-2 tracking-tight">{stat.value}</p>
                        </div>
                    ))}
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-12">
                    <div className="lg:col-span-2 bg-white dark:bg-gray-800 shadow-2xl rounded-[3rem] border border-gray-100 dark:border-gray-700 overflow-hidden">
                        <div className="p-10 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                            <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight">Recent Reservations</h3>
                            <Link href="/admin/reservations" className="text-[10px] font-black text-gray-400 uppercase tracking-widest hover:text-[var(--color-primary)]">Manage All →</Link>
                        </div>
                        <div className="p-0 overflow-x-auto">
                            <table className="w-full text-left border-collapse">
                                <thead>
                                    <tr className="bg-gray-50 dark:bg-gray-900/50 text-gray-400 text-[10px] font-black uppercase tracking-widest">
                                        <th className="px-10 py-5">Client</th>
                                        <th className="px-10 py-5">Barber</th>
                                        <th className="px-10 py-5">Amount</th>
                                        <th className="px-10 py-5">Status</th>
                                        <th className="px-10 py-5">Reminders</th>
                                        <th className="px-10 py-5">SMS</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                    {stats?.latestReservations?.map((res) => (
                                        <tr key={res.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                            <td className="px-10 py-6">
                                                <div className="text-sm font-bold text-gray-900 dark:text-white">{res?.user?.name}</div>
                                                <div className="text-[10px] text-gray-400 font-medium">{res?.user?.email}</div>
                                            </td>
                                            <td className="px-10 py-6 text-sm text-gray-500 font-bold tracking-tight">
                                                {res?.barber?.user?.name}
                                            </td>
                                            <td className="px-10 py-6 text-sm font-black text-gray-900 dark:text-white">
                                                ${res.total_price}
                                            </td>
                                            <td className="px-10 py-6">
                                                <span className={`px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest ${
                                                    res.status === 'confirmed' ? 'bg-green-100 text-green-700' : 
                                                    res.status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700'
                                                }`}>
                                                    {res.status}
                                                </span>
                                            </td>
                                            <td className="px-10 py-6 flex flex-col gap-1">
                                                {res.reminders?.length > 0 ? res.reminders.map(rem => (
                                                    <span key={rem.id} className={`w-max px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide ${
                                                        rem.status === 'sent' ? 'bg-blue-100 text-blue-700' :
                                                        rem.status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700'
                                                    }`}>
                                                        {rem.type}: {rem.status}
                                                    </span>
                                                )) : (
                                                    <span className="text-[10px] text-gray-400 font-medium">None</span>
                                                )}
                                            </td>
                                            <td className="px-10 py-6">
                                                {res.sms_deliveries?.length > 0 ? res.sms_deliveries.map(sms => (
                                                    <span key={sms.id} className={`w-max px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide ${
                                                        sms.status === 'sent' ? 'bg-indigo-100 text-indigo-700' :
                                                        sms.status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700'
                                                    }`}>
                                                        {sms.status}
                                                    </span>
                                                )) : (
                                                    <span className="text-[10px] text-gray-400 font-medium">None</span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                    {(!stats?.latestReservations || stats.latestReservations.length === 0) && (
                                        <tr>
                                            <td colSpan="6" className="px-10 py-12 text-center text-gray-400 font-black uppercase text-xs tracking-widest">No recent reservations found.</td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 shadow-2xl rounded-[3rem] border border-gray-100 dark:border-gray-700 p-12 flex flex-col justify-between">
                        <div>
                            <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight mb-10">Platform Vitals</h3>
                            <div className="space-y-10">
                                {[
                                    { name: 'Active Barbers', value: stats?.activeBarbers || 0, target: 50, color: 'bg-red-500' },
                                    { name: 'Platform Users', value: stats?.totalUsers || 0, target: 1000, color: 'bg-blue-500' },
                                    { name: 'Reservations Today', value: stats?.reservationsToday || 0, target: 200, color: 'bg-green-500' },
                                ].map((item) => (
                                    <div key={item.name} className="flex flex-col space-y-3">
                                        <div className="flex justify-between items-center">
                                            <span className="text-sm font-black text-gray-700 dark:text-gray-300">{item.name}</span>
                                            <span className="text-[10px] font-black uppercase tracking-widest text-gray-500">{item.value} / {item.target}</span>
                                        </div>
                                        <div className="h-3 w-full bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                            <div className={`h-full ${item.color}`} style={{ width: `${Math.min((item.value / item.target) * 100, 100)}%` }}></div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                        
                        <div className="mt-12 p-8 bg-gray-50 dark:bg-gray-900/50 rounded-[2rem] border border-gray-100 dark:border-gray-800">
                            <div className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 text-center">Global Performance</div>
                            <div className="text-3xl font-black text-center text-gray-900 dark:text-white tracking-tighter">Healthy</div>
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
