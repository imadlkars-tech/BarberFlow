import React, { useState, useEffect } from 'react';
import AdminLayout from '../../Layouts/AdminLayout';
import { Head } from '@inertiajs/react';
import axios from 'axios';

export default function ChatMonitoring() {
    const [conversations, setConversations] = useState([]);
    const [selectedId, setSelectedId] = useState(null);
    const [selectedMessages, setSelectedMessages] = useState([]);
    const [activeTab, setActiveTab] = useState('active'); // 'active' or 'archived'
    const [searchQuery, setSearchQuery] = useState('');
    const [loadingList, setLoadingList] = useState(true);
    const [loadingChat, setLoadingChat] = useState(false);

    const fetchConversations = async () => {
        setLoadingList(true);
        try {
            const { data } = await axios.get('/admin/chat/conversations', {
                params: {
                    status: activeTab,
                    search: searchQuery
                }
            });
            setConversations(data.conversations.data || []);
        } catch (error) {
            console.error('Failed to load conversations for monitoring', error);
        } finally {
            setLoadingList(false);
        }
    };

    const fetchChatMessages = async (id) => {
        setLoadingChat(true);
        try {
            // Read-only check: we bypass delivered/read markers since it is admin monitoring
            const { data } = await axios.get(`/chat/${id}`);
            setSelectedMessages(data.messages.data.reverse() || []);
        } catch (error) {
            console.error('Failed to load chat details', error);
        } finally {
            setLoadingChat(false);
        }
    };

    useEffect(() => {
        fetchConversations();
    }, [activeTab, searchQuery]);

    useEffect(() => {
        if (selectedId) {
            fetchChatMessages(selectedId);
        }
    }, [selectedId]);

    const handleSelectConversation = (id) => {
        setSelectedId(id);
    };

    const handleModerateArchive = async (conv, e) => {
        e.stopPropagation();
        const nextStatus = conv.status === 'active' ? 'archived' : 'active';
        try {
            await axios.put(`/chat/${conv.id}/status`, { status: nextStatus });
            if (selectedId === conv.id) {
                setSelectedId(null);
                setSelectedMessages([]);
            }
            fetchConversations();
        } catch (error) {
            console.error('Failed to update status by admin', error);
        }
    };

    return (
        <AdminLayout>
            <Head title="Admin Chat Monitoring | BarberFlow" />
            
            <div className="py-8">
                <div className="mb-8">
                    <h1 className="text-4xl font-black text-gray-900 dark:text-white tracking-tighter">Chat <span className="text-[var(--color-primary)]">Monitoring</span></h1>
                    <p className="text-gray-500 font-medium mt-2">Real-time system oversight of direct message channels for platform safety and moderation.</p>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-[380px_1fr] gap-8 bg-white dark:bg-gray-800 rounded-[2rem] shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden h-[680px]">
                    
                    {/* Sidebar list */}
                    <div className="flex flex-col border-r border-gray-100 dark:border-gray-700 h-full overflow-hidden">
                        <div className="p-6 border-b border-gray-50 dark:border-gray-700 shrink-0">
                            <input 
                                type="text"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Search by name..."
                                className="w-full bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm font-bold text-gray-950 dark:text-white placeholder-gray-400 focus:outline-none transition"
                            />
                            
                            <div className="flex gap-2 mt-4">
                                <button
                                    onClick={() => setActiveTab('active')}
                                    className={`px-3 py-1.5 text-[10px] font-black uppercase tracking-wider rounded-lg transition ${activeTab === 'active' ? 'bg-indigo-600 text-white' : 'bg-gray-50 dark:bg-gray-700 text-gray-400 hover:text-gray-900'}`}
                                >
                                    Active Channel
                                </button>
                                <button
                                    onClick={() => setActiveTab('archived')}
                                    className={`px-3 py-1.5 text-[10px] font-black uppercase tracking-wider rounded-lg transition ${activeTab === 'archived' ? 'bg-indigo-600 text-white' : 'bg-gray-50 dark:bg-gray-700 text-gray-400 hover:text-gray-900'}`}
                                >
                                    Archived Channels
                                </button>
                            </div>
                        </div>

                        {/* List */}
                        <div className="flex-1 overflow-y-auto p-4 space-y-2">
                            {loadingList && conversations.length === 0 ? (
                                <div className="text-center py-6 text-xs text-gray-400 font-bold uppercase tracking-wider">Loading...</div>
                            ) : conversations.length === 0 ? (
                                <div className="text-center py-6 text-xs text-gray-400 font-bold uppercase tracking-wider">No active direct message streams.</div>
                            ) : (
                                conversations.map((conv) => {
                                    const isSelected = selectedId === conv.id;
                                    return (
                                        <div 
                                            key={conv.id}
                                            onClick={() => handleSelectConversation(conv.id)}
                                            className={`p-4 rounded-xl cursor-pointer transition select-none flex flex-col gap-2 ${isSelected ? 'bg-indigo-50 dark:bg-gray-700/60 border-l-4 border-indigo-600' : 'hover:bg-gray-50 dark:hover:bg-gray-700/30'}`}
                                        >
                                            <div className="flex justify-between items-start">
                                                <div className="text-xs font-bold text-gray-400 uppercase tracking-tighter">Channel ID: #{conv.id}</div>
                                                <button
                                                    onClick={(e) => handleModerateArchive(conv, e)}
                                                    className={`px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-wider border ${conv.status === 'active' ? 'border-red-200 text-red-600 hover:bg-red-50' : 'border-green-200 text-green-600 hover:bg-green-50'}`}
                                                >
                                                    {conv.status === 'active' ? 'Force Archive' : 'Activate'}
                                                </button>
                                            </div>
                                            <div className="text-sm font-bold text-gray-950 dark:text-white">
                                                {conv.client?.name} ↔ {conv.barber?.user?.name || 'Barber'}
                                            </div>
                                            <div className="text-xs text-gray-400 truncate font-medium">
                                                {conv.latest_message ? conv.latest_message.body : 'Empty convo'}
                                            </div>
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    </div>

                    {/* Chat preview stream */}
                    <div className="flex flex-col h-full overflow-hidden bg-gray-50/50 dark:bg-gray-900/50">
                        {selectedId ? (
                            <>
                                <div className="p-6 border-b border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shrink-0">
                                    <h3 className="text-sm font-black uppercase tracking-wider text-gray-950 dark:text-white">Read-Only Live Channel Preview</h3>
                                </div>
                                
                                <div className="flex-1 overflow-y-auto p-6 space-y-4">
                                    {loadingChat ? (
                                        <div className="text-center py-6 text-xs text-gray-400 font-bold uppercase tracking-wider">Loading history...</div>
                                    ) : (
                                        selectedMessages.map((msg) => (
                                            <div key={msg.id} className="flex flex-col gap-1">
                                                <div className="flex items-center gap-2">
                                                    <span className="text-xs font-black uppercase text-indigo-600">{msg.sender?.name}</span>
                                                    <span className="text-[9px] font-bold text-gray-400">{new Date(msg.created_at).toLocaleString()}</span>
                                                </div>
                                                <div className="p-3 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl text-sm font-medium text-gray-900 dark:text-white w-max max-w-[80%] leading-relaxed">
                                                    {msg.body}
                                                    {msg.attachments?.map((att, idx) => (
                                                        <div key={idx} className="mt-2 text-xs font-black text-gray-400 uppercase tracking-wide">
                                                            Attachment: {att.file_name}
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        ))
                                    )}
                                </div>
                            </>
                        ) : (
                            <div className="flex-1 flex flex-col items-center justify-center text-center p-8">
                                <span className="text-4xl">🕵️‍♂️</span>
                                <h3 className="text-sm font-black text-gray-400 uppercase tracking-widest mt-4">Select Stream</h3>
                                <p className="text-xs font-bold text-gray-400 mt-2">Select a channel from the left sidebar to audit and moderate.</p>
                            </div>
                        )}
                    </div>

                </div>
            </div>
        </AdminLayout>
    );
}
