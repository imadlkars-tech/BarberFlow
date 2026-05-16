import React from 'react';
import AdminLayout from '../../Layouts/AdminLayout';
import { Head, usePage } from '@inertiajs/react';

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

                <div className="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
                    {[
                        { label: 'Total Users', value: stats?.totalUsers || 0, color: 'border-blue-500', icon: '👤' },
                        { label: 'Active Barbers', value: stats?.activeBarbers || 0, color: 'border-red-500', icon: '💈' },
                        { label: 'Today Booking', value: stats?.reservationsToday || 0, color: 'border-green-500', icon: '📅' },
                        { label: 'Monthly Revenue', value: `$${stats?.monthlyRevenue || '0.00'}`, color: 'border-purple-500', icon: '💰' },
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

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-12">
                    <div className="bg-white dark:bg-gray-800 shadow-2xl rounded-[3rem] border border-gray-100 dark:border-gray-700 overflow-hidden">
                        <div className="p-10 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                            <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight">Recent Activity</h3>
                            <button className="text-xs font-black text-gray-400 uppercase tracking-widest hover:text-[var(--color-primary)]">View Logs</button>
                        </div>
                        <div className="p-0">
                            <table className="w-full text-left border-collapse">
                                <thead>
                                    <tr className="bg-gray-50 dark:bg-gray-900/50 text-gray-400 text-[10px] font-black uppercase tracking-widest">
                                        <th className="px-10 py-5">Event</th>
                                        <th className="px-10 py-5">Source</th>
                                        <th className="px-10 py-5">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr className="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                        <td className="px-10 py-6 text-sm font-bold text-gray-700 dark:text-gray-300 italic uppercase">System Init</td>
                                        <td className="px-10 py-6 text-xs text-gray-500 font-medium tracking-tight">Deployment Agent</td>
                                        <td className="px-10 py-6">
                                            <span className="px-3 py-1 bg-green-100 text-green-700 rounded-full text-[10px] font-black uppercase tracking-widest">Success</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colSpan="3" className="px-10 py-12 text-center text-gray-400 font-black uppercase text-xs tracking-widest">Monitoring background processes...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 shadow-2xl rounded-[3rem] border border-gray-100 dark:border-gray-700 p-12">
                        <h3 className="text-xl font-black text-gray-900 dark:text-white tracking-tight mb-10">Infrastructure Health</h3>
                        <div className="space-y-10">
                            {[
                                { name: 'PostgreSQL Engine', status: 'Healthy', load: '12%' },
                                { name: 'Redis Cache Layer', status: 'Active', load: '3%' },
                                { name: 'Stripe API Bridge', status: 'Connected', load: '0%' },
                            ].map((item) => (
                                <div key={item.name} className="flex flex-col space-y-3">
                                    <div className="flex justify-between items-center">
                                        <span className="text-sm font-black text-gray-700 dark:text-gray-300">{item.name}</span>
                                        <span className="text-[10px] font-black uppercase tracking-widest text-green-500">{item.status}</span>
                                    </div>
                                    <div className="h-2 w-full bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                        <div className="h-full bg-[var(--color-primary)]" style={{ width: item.load }}></div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
