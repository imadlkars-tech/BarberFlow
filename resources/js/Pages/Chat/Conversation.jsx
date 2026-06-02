import React, { useState, useEffect, useRef } from 'react';
import axios from 'axios';

export default function ConversationView({ conversationId, currentUser, onlineUsers }) {
    const [conversation, setConversation] = useState(null);
    const [messages, setMessages] = useState([]);
    const [body, setBody] = useState('');
    const [isTyping, setIsTyping] = useState(false);
    const [typingUser, setTypingUser] = useState(null);
    const [attachment, setAttachment] = useState(null);
    const [loading, setLoading] = useState(true);
    const [page, setPage] = useState(1);
    const [hasMore, setHasMore] = useState(true);
    const [sending, setSending] = useState(false);

    const messageEndRef = useRef(null);
    const typingTimerRef = useRef(null);
    const fileInputRef = useRef(null);

    const fetchMessages = async (resetPage = false) => {
        const targetPage = resetPage ? 1 : page;
        try {
            const { data } = await axios.get(`/chat/${conversationId}`, {
                params: { page: targetPage }
            });
            setConversation(data.conversation);
            
            if (resetPage) {
                setMessages(data.messages.data.reverse() || []);
                setPage(2);
                setHasMore(data.messages.next_page_url !== null);
            } else {
                const prevMessages = data.messages.data.reverse();
                setMessages(prev => [...prevMessages, ...prev]);
                setPage(prev => prev + 1);
                setHasMore(data.messages.next_page_url !== null);
            }
        } catch (error) {
            console.error('Failed to load conversation details', error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        setLoading(true);
        fetchMessages(true);

        // Mark unread messages as read on mount
        axios.post(`/chat/${conversationId}/read`).catch(() => {});
        axios.post(`/chat/${conversationId}/delivered`).catch(() => {});
    }, [conversationId]);

    // WebSocket Channel binding
    useEffect(() => {
        if (!window.Echo) return;

        const channel = window.Echo.private(`conversations.${conversationId}`)
            .listen('.message.sent', (e) => {
                // If message is from others, append and trigger read receipt
                if (e.message.sender_id !== currentUser.id) {
                    setMessages(prev => [...prev, e.message]);
                    
                    // Mark as delivered/read dynamically
                    axios.post(`/chat/${conversationId}/read`).catch(() => {});
                    axios.post(`/chat/${conversationId}/delivered`).catch(() => {});
                }
            })
            .listen('.chat.typing', (e) => {
                if (e.user_id !== currentUser.id) {
                    setTypingUser(e.typing ? e.user_name : null);
                }
            })
            .listen('.message.read', (e) => {
                setMessages(prev => prev.map(msg => {
                    if (e.message_ids.includes(msg.id)) {
                        return { ...msg, read_at: e.read_at };
                    }
                    return msg;
                }));
            })
            .listen('.message.delivered', (e) => {
                setMessages(prev => prev.map(msg => {
                    if (e.message_ids.includes(msg.id)) {
                        return { ...msg, delivered_at: e.delivered_at };
                    }
                    return msg;
                }));
            })
            .listen('.message.reaction', (e) => {
                setMessages(prev => prev.map(msg => {
                    if (msg.id === e.message_id) {
                        return { ...msg, reactions: e.reactions };
                    }
                    return msg;
                }));
            });

        return () => {
            window.Echo.leave(`conversations.${conversationId}`);
        };
    }, [conversationId]);

    useEffect(() => {
        messageEndRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [messages, typingUser]);

    const handleSend = async (e) => {
        e.preventDefault();
        if (!body.trim() && !attachment) return;

        setSending(true);

        const formData = new FormData();
        formData.append('body', body);
        if (attachment) {
            formData.append('attachment', attachment);
        }

        // Optimistic UI updates
        const tempId = Date.now();
        const optimisticMsg = {
            id: tempId,
            sender_id: currentUser.id,
            body: body,
            created_at: new Date().toISOString(),
            sender: currentUser,
            read_at: null,
            delivered_at: null,
            attachments: attachment ? [{
                file_name: attachment.name,
                file_type: attachment.type.includes('image') ? 'image' : 'file',
                file_size: attachment.size,
                url: URL.createObjectURL(attachment)
            }] : []
        };

        setMessages(prev => [...prev, optimisticMsg]);
        setBody('');
        setAttachment(null);

        try {
            const { data } = await axios.post(`/chat/${conversationId}/message`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });

            // Replace optimistic message with actual DB record
            setMessages(prev => prev.map(m => m.id === tempId ? data.message : m));
        } catch (error) {
            console.error('Failed to send message', error);
            // Mark optimistic message as failed
            setMessages(prev => prev.filter(m => m.id !== tempId));
        } finally {
            setSending(false);
        }
    };

    const handleKeyDown = () => {
        if (!isTyping) {
            setIsTyping(true);
            axios.post(`/chat/${conversationId}/typing`, { typing: true }).catch(() => {});
        }

        clearTimeout(typingTimerRef.current);
        typingTimerRef.current = setTimeout(() => {
            setIsTyping(false);
            axios.post(`/chat/${conversationId}/typing`, { typing: false }).catch(() => {});
        }, 2000);
    };

    const handleReaction = async (messageId, reaction) => {
        try {
            await axios.post(`/chat/message/${messageId}/reaction`, { reaction });
            // Let WS update reactions locally
        } catch (error) {
            console.error('Failed to update reaction', error);
        }
    };

    const getParticipantName = () => {
        if (!conversation) return 'Chat';
        if (currentUser.role === 'client') {
            return conversation.barber?.user?.name || 'Barber';
        }
        return conversation.client?.name || 'Client';
    };

    const getParticipantId = () => {
        if (!conversation) return null;
        return currentUser.role === 'client' ? conversation.barber?.user?.id : conversation.client?.id;
    };

    const isParticipantOnline = () => {
        const id = getParticipantId();
        return id ? onlineUsers.has(id) : false;
    };

    const getStatusIcon = (msg) => {
        if (msg.read_at) {
            return (
                <span className="text-emerald-500 font-black text-xs" title="Read">✓✓</span>
            );
        }
        if (msg.delivered_at) {
            return (
                <span className="text-gray-400 font-black text-xs" title="Delivered">✓✓</span>
            );
        }
        return (
            <span className="text-gray-300 font-bold text-xs" title="Sent">✓</span>
        );
    };

    return (
        <div className="flex flex-col h-full bg-white dark:bg-gray-900 border-l border-gray-100 dark:border-gray-800">
            {/* Header */}
            <div className="p-6 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between shrink-0 bg-white/80 dark:bg-gray-900/80 backdrop-blur-md sticky top-0 z-10">
                <div className="flex items-center gap-3">
                    <div className="relative">
                        <div className="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center font-black text-[var(--color-primary)] dark:text-white uppercase shadow-sm">
                            {getParticipantName().substring(0, 2)}
                        </div>
                        <span className={`absolute bottom-0 right-0 block h-3.5 w-3.5 rounded-full border-2 border-white dark:border-gray-900 ${isParticipantOnline() ? 'bg-green-500' : 'bg-gray-300'}`} />
                    </div>
                    <div>
                        <h2 className="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">{getParticipantName()}</h2>
                        <span className="text-xs font-bold text-gray-400">
                            {isParticipantOnline() ? 'Online Ready' : 'Away'}
                        </span>
                    </div>
                </div>
            </div>

            {/* Message Stream */}
            <div className="flex-1 overflow-y-auto p-6 space-y-4 bg-gray-50/50 dark:bg-gray-950/10">
                {loading ? (
                    <div className="text-center py-6 text-sm text-gray-400 font-bold">Loading message history...</div>
                ) : (
                    <>
                        {hasMore && (
                            <div className="text-center py-2">
                                <button 
                                    onClick={() => fetchMessages()}
                                    className="px-4 py-2 border border-gray-200 dark:border-gray-800 text-xs font-black uppercase tracking-widest text-gray-500 hover:text-gray-900 rounded-full transition bg-white dark:bg-gray-900"
                                >
                                    Load previous messages
                                </button>
                            </div>
                        )}

                        {messages.map((msg) => {
                            const isMe = msg.sender_id === currentUser.id;

                            return (
                                <div key={msg.id} className={`flex flex-col ${isMe ? 'items-end' : 'items-start'}`}>
                                    <div className="flex items-end gap-2 max-w-[80%] group relative">
                                        
                                        {/* Avatar for recipient */}
                                        {!isMe && (
                                            <div className="w-8 h-8 rounded-xl bg-gray-200 dark:bg-gray-800 flex items-center justify-center font-bold text-xs text-gray-600 dark:text-white shrink-0 shadow-sm uppercase">
                                                {msg.sender?.name?.substring(0, 2)}
                                            </div>
                                        )}

                                        <div className={`p-4 rounded-[1.5rem] shadow-sm font-medium text-sm leading-relaxed ${isMe ? 'bg-[var(--color-primary)] text-white rounded-br-none' : 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white border border-gray-100 dark:border-gray-800 rounded-bl-none'}`}>
                                            {/* Text Body */}
                                            {msg.body}

                                            {/* Attachments */}
                                            {msg.attachments?.map((att, idx) => (
                                                <div key={idx} className="mt-3 p-2 rounded-xl bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 flex items-center gap-2">
                                                    {att.file_type === 'image' ? (
                                                        <img src={att.url} alt="Attachment" className="max-w-xs max-h-40 rounded-lg object-cover cursor-pointer hover:scale-105 transition" />
                                                    ) : (
                                                        <a href={att.url} target="_blank" rel="noopener noreferrer" className="flex items-center gap-2 text-xs font-black uppercase tracking-widest hover:underline text-[var(--color-primary)] dark:text-white">
                                                            📎 {att.file_name} ({(att.file_size / 1024).toFixed(1)} KB)
                                                        </a>
                                                    )}
                                                </div>
                                            ))}
                                            
                                            {/* Reaction Badges */}
                                            {msg.reactions?.length > 0 && (
                                                <div className="flex gap-1 mt-2">
                                                    {msg.reactions.map((react, rIdx) => (
                                                        <span key={rIdx} className="bg-gray-100 dark:bg-gray-700 text-xs px-2 py-0.5 rounded-full" title={`Reacted by user ${react.user_ids?.join(', ')}`}>
                                                            {react.reaction} {react.count}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </div>

                                        {/* Status Checkmark & Reactions Picker */}
                                        <div className="flex flex-col justify-end items-center gap-1 select-none shrink-0">
                                            {/* Reaction Picker Button */}
                                            <div className="opacity-0 group-hover:opacity-100 transition flex gap-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-full px-2 py-1 shadow-md">
                                                {['👍', '❤️', '🔥', '😆'].map(emoji => (
                                                    <span 
                                                        key={emoji} 
                                                        onClick={() => handleReaction(msg.id, emoji)}
                                                        className="cursor-pointer hover:scale-125 transition text-xs"
                                                    >
                                                        {emoji}
                                                    </span>
                                                ))}
                                            </div>
                                            
                                            {isMe && getStatusIcon(msg)}
                                        </div>

                                    </div>
                                    <span className="text-[10px] font-bold text-gray-400 mt-1 uppercase tracking-tighter">
                                        {new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                                    </span>
                                </div>
                            );
                        })}

                        {/* Typing Animation */}
                        {typingUser && (
                            <div className="flex items-center gap-3">
                                <div className="w-8 h-8 rounded-xl bg-gray-200 dark:bg-gray-800 flex items-center justify-center font-bold text-xs text-gray-600 dark:text-white shrink-0 uppercase">
                                    {typingUser.substring(0, 2)}
                                </div>
                                <div className="bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 p-4 rounded-3xl rounded-bl-none border border-gray-100 dark:border-gray-800 flex items-center gap-2">
                                    <span className="text-xs font-bold">{typingUser} is typing</span>
                                    <div className="flex gap-1">
                                        <span className="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce" />
                                        <span className="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce [animation-delay:0.2s]" />
                                        <span className="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce [animation-delay:0.4s]" />
                                    </div>
                                </div>
                            </div>
                        )}
                    </>
                )}
                <div ref={messageEndRef} />
            </div>

            {/* Input Footer */}
            <form onSubmit={handleSend} className="p-6 border-t border-gray-100 dark:border-gray-800 flex flex-col gap-3 bg-white shrink-0">
                
                {/* Upload Attachment Indicator */}
                {attachment && (
                    <div className="flex items-center justify-between p-3 rounded-2xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                        <span className="text-xs font-bold text-gray-600 dark:text-gray-300">
                            Attachment: {attachment.name} ({(attachment.size / 1024).toFixed(1)} KB)
                        </span>
                        <button 
                            type="button" 
                            onClick={() => setAttachment(null)}
                            className="text-red-500 hover:text-red-700 font-bold text-xs uppercase"
                        >
                            Remove
                        </button>
                    </div>
                )}

                <div className="flex gap-3 items-center">
                    {/* File Upload Button */}
                    <button
                        type="button"
                        onClick={() => fileInputRef.current?.click()}
                        className="p-3 bg-gray-50 hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-500 hover:text-gray-900 rounded-2xl transition border border-gray-200 dark:border-gray-700"
                        title="Upload File"
                    >
                        📎
                    </button>
                    <input 
                        type="file" 
                        ref={fileInputRef} 
                        onChange={(e) => setAttachment(e.target.files[0])}
                        className="hidden" 
                    />

                    {/* Text Field */}
                    <input
                        type="text"
                        value={body}
                        onChange={(e) => setBody(e.target.value)}
                        onKeyDown={handleKeyDown}
                        placeholder="Type a message..."
                        className="flex-1 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl px-5 py-4 text-sm font-bold text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:border-[var(--color-primary)] focus:ring-0 transition"
                        disabled={sending}
                    />

                    {/* Submit */}
                    <button
                        type="submit"
                        disabled={sending || (!body.trim() && !attachment)}
                        className="bg-[var(--color-primary)] hover:bg-indigo-700 disabled:opacity-50 text-white rounded-2xl p-4 font-black uppercase text-xs tracking-widest transition flex items-center justify-center"
                    >
                        Send
                    </button>
                </div>
            </form>
        </div>
    );
}
