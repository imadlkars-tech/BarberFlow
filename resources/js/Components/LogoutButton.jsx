import React, { useState } from 'react';
import { router, usePage } from '@inertiajs/react';

export default function LogoutButton({ children = 'Logout', className = '', onBeforeLogout }) {
    const { csrfToken } = usePage().props || {};
    const [isLoggingOut, setIsLoggingOut] = useState(false);

    const handleLogout = (event) => {
        event.preventDefault();

        if (isLoggingOut) {
            return;
        }

        onBeforeLogout?.();
        setIsLoggingOut(true);

        router.post('/logout', {
            _token: csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        }, {
            preserveScroll: false,
            onFinish: () => setIsLoggingOut(false),
        });
    };

    return (
        <button
            type="button"
            onClick={handleLogout}
            disabled={isLoggingOut}
            className={className}
        >
            {isLoggingOut ? 'Logging out...' : children}
        </button>
    );
}
