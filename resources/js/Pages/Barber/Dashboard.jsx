import BarberLayout from '../../Layouts/BarberLayout';
import { Head, Link } from '@inertiajs/react';

export default function BarberDashboard({ barber, stats }) {
    const scheduleToday = stats?.todayReservations || [];
    const newReservations = stats?.upcomingSchedule || [];
    const monthlyEarnings = stats?.monthlyEarnings || '0.00';
    return (
        <BarberLayout>
            <Head title="Barber Dashboard" />
            
            <div className="mb-8 flex justify-between items-center">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Professional Dashboard</h1>
                    <p className="text-gray-500 mt-1">Manage your appointments, schedule, and earnings.</p>
                </div>
                <div className="flex items-center space-x-3 bg-white dark:bg-gray-800 p-3 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
                    <span className="text-sm font-medium text-gray-700 dark:text-gray-300">Accepting Walk-ins</span>
                    <label className="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" value="" className="sr-only peer" defaultChecked />
                        <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-[var(--color-primary)]/30 dark:peer-focus:ring-[var(--color-primary)]/80 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-[var(--color-primary)]"></div>
                    </label>
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-gray-500 text-xs font-black uppercase tracking-widest">Today</h3>
                    <p className="text-3xl font-black text-[var(--color-primary)] mt-2">{scheduleToday?.length || 0}</p>
                </div>
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-gray-500 text-xs font-black uppercase tracking-widest">Completed</h3>
                    <p className="text-3xl font-black text-blue-600 mt-2">{stats?.completedReservations || 0}</p>
                </div>
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-gray-500 text-xs font-black uppercase tracking-widest">Total Bookings</h3>
                    <p className="text-3xl font-black text-purple-600 mt-2">{stats?.totalBookings || 0}</p>
                </div>
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-gray-500 text-xs font-black uppercase tracking-widest">Monthly Earnings</h3>
                    <p className="text-3xl font-black text-green-600 mt-2">${monthlyEarnings}</p>
                </div>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-lg font-black text-gray-900 dark:text-white mb-6 flex items-center">
                        <span className="mr-2">🔥</span> Top Services
                    </h3>
                    <div className="space-y-4">
                        {stats?.topServices?.length > 0 ? stats.topServices.map((service, index) => (
                            <div key={index} className="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-100 dark:border-gray-800">
                                <span className="text-sm font-bold text-gray-700 dark:text-gray-300">{service.name}</span>
                                <span className="px-3 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-400 rounded-full text-[10px] font-black uppercase tracking-widest">{service.count} bookings</span>
                            </div>
                        )) : <p className="text-sm text-gray-500 italic">No service data available yet.</p>}
                    </div>
                </div>

                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-lg font-black text-gray-900 dark:text-white mb-6 flex items-center">
                        <span className="mr-2">📈</span> Busiest Days
                    </h3>
                    <div className="space-y-4">
                        {stats?.busiestDays?.length > 0 ? stats.busiestDays.map((day, index) => (
                            <div key={index} className="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-100 dark:border-gray-800">
                                <span className="text-sm font-bold text-gray-700 dark:text-gray-300">
                                    {new Date(day.reservation_date).toLocaleDateString(undefined, { weekday: 'long', month: 'short', day: 'numeric' })}
                                </span>
                                <span className="px-3 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-800 dark:text-purple-400 rounded-full text-[10px] font-black uppercase tracking-widest">{day.count} sessions</span>
                            </div>
                        )) : <p className="text-sm text-gray-500 italic">No schedule data available yet.</p>}
                    </div>
                </div>
            </div>

            <div className="bg-white dark:bg-gray-800 shadow-sm rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div className="p-6 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                    <h3 className="text-lg font-semibold text-gray-800 dark:text-white">Today's Schedule</h3>
                    <Link href="/barber/schedule" className="text-sm text-[var(--color-accent)] hover:underline">Manage Schedule</Link>
                </div>
                <div className="p-0 overflow-x-auto">
                    {scheduleToday?.length > 0 ? (
                        <table className="w-full text-left border-collapse min-w-[600px]">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-900/50 text-gray-500 text-xs uppercase">
                                    <th className="px-6 py-3 font-medium">Time</th>
                                    <th className="px-6 py-3 font-medium">Client</th>
                                    <th className="px-6 py-3 font-medium">Service</th>
                                    <th className="px-6 py-3 font-medium">Status</th>
                                    <th className="px-6 py-3 font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {scheduleToday.map(appointment => (
                                    <tr key={appointment.id}>
                                        <td className="px-6 py-4 text-sm font-medium">{appointment?.start_time || '--:--'} - {appointment?.end_time || '--:--'}</td>
                                        <td className="px-6 py-4 text-sm">{appointment?.user?.name || 'Client'}</td>
                                        <td className="px-6 py-4 text-sm">
                                            {appointment?.services?.length > 0 
                                                ? appointment.services.map(s => s.name).join(', ') 
                                                : 'General Service'}
                                        </td>
                                        <td className="px-6 py-4 text-sm">
                                            <span className="px-2 py-1 bg-green-100 text-green-800 rounded text-xs font-semibold">Confirmed</span>
                                        </td>
                                        <td className="px-6 py-4 text-sm">
                                            <Link href="/barber/reservations" className="text-[var(--color-primary)] hover:underline">View</Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    ) : (
                        <div className="p-12 text-center text-gray-500">
                            No appointments scheduled for today. Take a break!
                        </div>
                    )}
                </div>
            </div>
        </BarberLayout>
    );
}
