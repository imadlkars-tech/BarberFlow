import React, { useEffect, useState } from 'react';
import { router, usePage } from '@inertiajs/react';

export default function NotificationBell() {
    const { auth } = usePage().props || {};
    const [isOpen, setIsOpen] = useState(false);
    const [notifications, setNotifications] = useState([]);
    const [unreadCount, setUnreadCount] = useState(auth?.unreadNotificationsCount || 0);
    const [isLoading, setIsLoading] = useState(false);
    const [isFetching, setIsFetching] = useState(false);

    useEffect(() => {
        setUnreadCount(Number(auth?.unreadNotificationsCount || 0));
    }, [auth?.unreadNotificationsCount]);

    const fetchNotifications = async () => {
        try {
            setIsFetching(true);
            const response = await fetch('/api/notifications', {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            const nextNotifications = Array.isArray(data?.notifications)
                ? data.notifications
                : (Array.isArray(data?.notifications?.data) ? data.notifications.data : []);

            setNotifications(nextNotifications);
            setUnreadCount(Number(data?.unreadCount ?? nextNotifications.length));
        } catch (error) {
            console.error('Failed to fetch notifications', error);
        } finally {
            setIsFetching(false);
        }
    };

    useEffect(() => {
        if (auth?.user) {
            fetchNotifications();
            const interval = setInterval(fetchNotifications, 30000);
            return () => clearInterval(interval);
        }
    }, [auth?.user]);

    const markAsRead = (id) => {
        if (isLoading) return;
        setIsLoading(true);
        router.put(`/notifications/${id}/read`, {}, {
            onSuccess: fetchNotifications,
            onFinish: () => setIsLoading(false),
            preserveScroll: true,
        });
    };

    const markAllAsRead = (e) => {
        e.stopPropagation();
        if (isLoading) return;
        setIsLoading(true);
        router.put('/notifications/read-all', {}, {
            onSuccess: () => {
                setIsOpen(false);
                fetchNotifications();
            },
            onFinish: () => setIsLoading(false),
            preserveScroll: true,
        });
    };

    return (
        <div className="relative">
            <button
                onClick={() => setIsOpen(!isOpen)}
                className="relative p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-100 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-all transform active:scale-95"
                aria-label="Open notifications"
            >
                <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                {unreadCount > 0 && (
                    <span className="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-black w-5 h-5 flex items-center justify-center rounded-full border-2 border-white dark:border-gray-800 animate-pulse">
                        {unreadCount}
                    </span>
                )}
            </button>

            {isOpen && (
                <div className="absolute right-0 mt-4 w-80 bg-white dark:bg-gray-800 rounded-[2rem] shadow-2xl border border-gray-100 dark:border-gray-700 overflow-hidden z-[100] animate-in fade-in zoom-in duration-200 origin-top-right">
                    <div className="p-6 border-b border-gray-50 dark:border-gray-700 flex justify-between items-center bg-gray-50/50 dark:bg-gray-900/50">
                        <h3 className="text-sm font-black uppercase tracking-widest text-gray-900 dark:text-white">Alerts</h3>
                        <span className="text-[10px] font-black bg-[var(--color-primary)] text-white px-2 py-0.5 rounded-full">{unreadCount} New</span>
                    </div>
                    <div className="max-h-96 overflow-y-auto relative">
                        {isLoading && (
                            <div className="absolute inset-0 bg-white/50 dark:bg-gray-800/50 backdrop-blur-[1px] z-10 flex items-center justify-center">
                                <div className="w-6 h-6 border-2 border-[var(--color-primary)] border-t-transparent rounded-full animate-spin"></div>
                            </div>
                        )}
                        {isFetching && notifications.length === 0 ? (
                            <NotificationSkeleton />
                        ) : notifications.length > 0 ? (
                            notifications.map((notification) => (
                                <button
                                    type="button"
                                    key={notification.id}
                                    className="w-full text-left p-5 border-b border-gray-50 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer group"
                                    onClick={() => markAsRead(notification.id)}
                                >
                                    <div className="flex justify-between items-start mb-1">
                                        <h4 className="text-xs font-black text-gray-900 dark:text-white uppercase tracking-tight group-hover:text-[var(--color-primary)] transition-colors">{notification.title}</h4>
                                        <span className="text-[10px] text-gray-400 font-bold">{new Date(notification.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
                                    </div>
                                    <p className="text-xs text-gray-500 font-medium leading-relaxed line-clamp-2">{notification.message}</p>
                                </button>
                            ))
                        ) : (
                            <div className="p-10 text-center">
                                <p className="text-[10px] font-black text-gray-400 uppercase tracking-widest">No new alerts</p>
                                <p className="mt-2 text-xs text-gray-400">You are all caught up.</p>
                            </div>
                        )}
                    </div>
                    {notifications.length > 0 && (
                        <button
                            type="button"
                            onClick={markAllAsRead}
                            disabled={isLoading}
                            className="w-full py-4 text-[10px] font-black uppercase tracking-widest text-gray-400 hover:text-[var(--color-primary)] bg-gray-50 dark:bg-gray-900/50 transition border-t border-gray-50 dark:border-gray-700 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {isLoading ? 'Clearing...' : 'Clear all'}
                        </button>
                    )}
                </div>
            )}
        </div>
    );
}

function NotificationSkeleton() {
    return (
        <div className="p-5 space-y-5">
            {[...Array(3)].map((_, index) => (
                <div key={index} className="space-y-3">
                    <div className="flex justify-between">
                        <div className="h-3 w-28 rounded-full bg-gray-100 dark:bg-gray-700 animate-pulse"></div>
                        <div className="h-3 w-10 rounded-full bg-gray-100 dark:bg-gray-700 animate-pulse"></div>
                    </div>
                    <div className="h-3 w-full rounded-full bg-gray-100 dark:bg-gray-700 animate-pulse"></div>
                    <div className="h-3 w-2/3 rounded-full bg-gray-100 dark:bg-gray-700 animate-pulse"></div>
                </div>
            ))}
        </div>
    );
}
