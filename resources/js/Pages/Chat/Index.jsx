import React, { useState, useEffect, useRef } from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import BarberLayout from '../../Layouts/BarberLayout';
import AdminLayout from '../../Layouts/AdminLayout';
import { Head } from '@inertiajs/react';
import axios from 'axios';
import ConversationView from './Conversation';

export default function ChatIndex({ currentUser }) {
    const [conversations, setConversations] = useState([]);
    const [selectedId, setSelectedId] = useState(null);
    const [activeTab, setActiveTab] = useState('active'); // 'active' or 'archived'
    const [searchQuery, setSearchQuery] = useState('');
    const [onlineUsers, setOnlineUsers] = useState(new Set());
    const [loading, setLoading] = useState(true);

    const Layout = currentUser.role === 'admin' 
        ? AdminLayout 
        : (currentUser.role === 'barber' ? BarberLayout : ClientLayout);

    const fetchConversations = async () => {
        setLoading(true);
        try {
            const { data } = await axios.get('/chat/conversations', {
                params: {
                    status: activeTab,
                    search: searchQuery
                }
            });
            setConversations(data.conversations.data || []);
        } catch (error) {
            console.error('Failed to load conversations', error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchConversations();
    }, [activeTab, searchQuery]);

    // Presence Channel setup
    useEffect(() => {
        if (!window.Echo) return;

        const channel = window.Echo.join('online')
            .here((users) => {
                const onlineIds = new Set(users.map(u => u.id));
                setOnlineUsers(onlineIds);
            })
            .joining((user) => {
                setOnlineUsers(prev => {
                    const next = new Set(prev);
                    next.add(user.id);
                    return next;
                });
            })
            .leaving((user) => {
                setOnlineUsers(prev => {
                    const next = new Set(prev);
                    next.delete(user.id);
                    return next;
                });
            });

        return () => {
            window.Echo.leave('online');
        };
    }, []);

    const handleSelectConversation = (id) => {
        setSelectedId(id);
        // Optimistically clear unread counts on select
        setConversations(prev => prev.map(c => {
            if (c.id === id) {
                return { ...c, unread_count: 0 };
            }
            return c;
        }));
    };

    const getParticipantName = (conv) => {
        if (currentUser.role === 'client') {
            return conv.barber?.user?.name || 'Barber';
        }
        return conv.client?.name || 'Client';
    };

    const getParticipantId = (conv) => {
        if (currentUser.role === 'client') {
            return conv.barber?.user?.id;
        }
        return conv.client?.id;
    };

    const handleArchiveToggle = async (conv, e) => {
        e.stopPropagation();
        const nextStatus = conv.status === 'active' ? 'archived' : 'active';
        try {
            await axios.put(`/chat/${conv.id}/status`, { status: nextStatus });
            if (selectedId === conv.id) {
                setSelectedId(null);
            }
            fetchConversations();
        } catch (error) {
            console.error('Failed to toggle status', error);
        }
    };

    return (
        <Layout>
            <Head title="Direct Chat | BarberFlow" />
            
            <div className="flex h-[calc(100vh-80px)] bg-gray-50 dark:bg-gray-950 overflow-hidden font-sans">
                {/* Conversation List Sidebar */}
                <div className="w-full md:w-96 flex flex-col border-r border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shrink-0">
                    {/* Header */}
                    <div className="p-6 border-b border-gray-100 dark:border-gray-800">
                        <h1 className="text-2xl font-black text-gray-900 dark:text-white tracking-tight uppercase">Messages</h1>
                        
                        {/* Search */}
                        <div className="mt-4 relative">
                            <input 
                                type="text"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Search conversations..."
                                className="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl px-5 py-3 text-sm font-bold text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:border-[var(--color-primary)] focus:ring-0 transition"
                            />
                        </div>

                        {/* Tabs */}
                        <div className="flex gap-2 mt-4">
                            <button
                                onClick={() => setActiveTab('active')}
                                className={`px-4 py-2 text-xs font-black uppercase tracking-widest rounded-xl transition ${activeTab === 'active' ? 'bg-[var(--color-primary)] text-white' : 'bg-gray-50 dark:bg-gray-800 text-gray-500 hover:text-gray-900'}`}
                            >
                                Active
                            </button>
                            <button
                                onClick={() => setActiveTab('archived')}
                                className={`px-4 py-2 text-xs font-black uppercase tracking-widest rounded-xl transition ${activeTab === 'archived' ? 'bg-[var(--color-primary)] text-white' : 'bg-gray-50 dark:bg-gray-800 text-gray-500 hover:text-gray-900'}`}
                            >
                                Archived
                            </button>
                        </div>
                    </div>

                    {/* Conversations List */}
                    <div className="flex-1 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-800/40 p-2 space-y-1">
                        {loading && conversations.length === 0 ? (
                            <div className="p-6 text-center text-sm text-gray-400 font-bold">Loading...</div>
                        ) : conversations.length === 0 ? (
                            <div className="p-6 text-center text-sm text-gray-400 font-bold uppercase tracking-wider">No conversations found.</div>
                        ) : (
                            conversations.map((conv) => {
                                const participantId = getParticipantId(conv);
                                const isOnline = onlineUsers.has(participantId);
                                const isSelected = selectedId === conv.id;

                                return (
                                    <div
                                        key={conv.id}
                                        onClick={() => handleSelectConversation(conv.id)}
                                        className={`flex items-center justify-between p-4 rounded-2xl cursor-pointer transition select-none ${isSelected ? 'bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700' : 'hover:bg-gray-50/50 dark:hover:bg-gray-800/40 border border-transparent'}`}
                                    >
                                        <div className="flex items-center gap-3 min-w-0">
                                            {/* Avatar + Status Indicator */}
                                            <div className="relative shrink-0">
                                                <div className="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center font-black text-[var(--color-primary)] dark:text-white uppercase shadow-sm">
                                                    {getParticipantName(conv).substring(0, 2)}
                                                </div>
                                                <span className={`absolute bottom-0 right-0 block h-3.5 w-3.5 rounded-full border-2 border-white dark:border-gray-900 ${isOnline ? 'bg-green-500' : 'bg-gray-300'}`} />
                                            </div>

                                            <div className="min-w-0">
                                                <div className="text-sm font-black text-gray-900 dark:text-white truncate">
                                                    {getParticipantName(conv)}
                                                </div>
                                                <div className="text-xs font-bold text-gray-400 truncate mt-1">
                                                    {conv.latest_message ? conv.latest_message.body : 'No messages yet'}
                                                </div>
                                            </div>
                                        </div>

                                        {/* Badges / Controls */}
                                        <div className="flex flex-col items-end gap-2 shrink-0">
                                            {conv.unread_count > 0 && (
                                                <span className="bg-[var(--color-primary)] text-white text-[10px] font-black rounded-full h-5 px-1.5 flex items-center justify-center uppercase">
                                                    {conv.unread_count}
                                                </span>
                                            )}
                                            <button 
                                                onClick={(e) => handleArchiveToggle(conv, e)}
                                                className="text-gray-400 hover:text-gray-600 dark:hover:text-white transition"
                                                title={conv.status === 'active' ? 'Archive Chat' : 'Unarchive Chat'}
                                            >
                                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>
                </div>

                {/* Selected Conversation Area */}
                <div className="flex-1 hidden md:flex flex-col bg-white dark:bg-gray-900">
                    {selectedId ? (
                        <ConversationView 
                            conversationId={selectedId} 
                            currentUser={currentUser}
                            onlineUsers={onlineUsers}
                        />
                    ) : (
                        <div className="flex-1 flex flex-col items-center justify-center text-center p-8 bg-gray-50/50 dark:bg-gray-950/20">
                            <span className="text-4xl">💬</span>
                            <h2 className="text-lg font-black text-gray-800 dark:text-gray-200 mt-4 uppercase tracking-wider">No Conversation Selected</h2>
                            <p className="text-sm font-bold text-gray-400 max-w-sm mt-2">Select a chat from the sidebar to start messaging in real-time.</p>
                        </div>
                    )}
                </div>
            </div>
        </Layout>
    );
}
