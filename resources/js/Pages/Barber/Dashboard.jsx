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

            <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-gray-500 text-sm font-medium">Today's Appointments</h3>
                    <p className="text-3xl font-bold text-[var(--color-primary)] mt-2">{scheduleToday?.length || 0}</p>
                </div>
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-gray-500 text-sm font-medium">Pending Requests</h3>
                    <p className="text-3xl font-bold text-yellow-600 mt-2">{newReservations?.length || 0}</p>
                </div>
                <div className="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-100 dark:border-gray-700">
                    <h3 className="text-gray-500 text-sm font-medium">Monthly Earnings</h3>
                    <p className="text-3xl font-bold text-green-600 mt-2">${monthlyEarnings}</p>
                </div>
            </div>

            <div className="bg-white dark:bg-gray-800 shadow-sm rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div className="p-6 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                    <h3 className="text-lg font-semibold text-gray-800 dark:text-white">Today's Schedule</h3>
                    <Link href="/barber/schedule" className="text-sm text-[var(--color-accent)] hover:underline">Manage Schedule</Link>
                </div>
                <div className="p-0">
                    {scheduleToday?.length > 0 ? (
                        <table className="w-full text-left border-collapse">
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
                                            <button className="text-[var(--color-primary)] hover:underline">View</button>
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
