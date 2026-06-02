import React, { useState } from 'react';
import ClientLayout from '../../Layouts/ClientLayout';
import { Head, Link, router } from '@inertiajs/react';
import axios from 'axios';

export default function AIRecommendations({ recommendations = [] }) {
    const barbers = recommendations.filter(r => r.type === 'barber');
    const services = recommendations.filter(r => r.type === 'service');
    const slots = recommendations.filter(r => r.type === 'slot');

    // Chatbot State
    const [messages, setMessages] = useState([
        { sender: 'assistant', text: 'Hi! I am your AI Booking Assistant. I can help with reservations, loyalty points, subscription plans, and FAQs. Ask me anything!' }
    ]);
    const [input, setInput] = useState('');
    const [loading, setLoading] = useState(false);
    const [sessionId] = useState(() => 'sess_' + Math.random().toString(36).substring(2, 15));

    const handleSendMessage = async (e) => {
        e.preventDefault();
        if (!input.trim() || loading) return;

        const userText = input.trim();
        setInput('');
        setMessages(prev => [...prev, { sender: 'user', text: userText }]);
        setLoading(true);

        try {
            const response = await axios.post('/ai/chat', {
                message: userText,
                session_id: sessionId
            });

            setMessages(prev => [...prev, {
                sender: 'assistant',
                text: response.data.response,
                intent: response.data.intent
            }]);
        } catch (error) {
            setMessages(prev => [...prev, {
                sender: 'assistant',
                text: 'Sorry, I encountered an error processing that. Please try again.'
            }]);
        } finally {
            setLoading(false);
        }
    };

    return (
        <ClientLayout>
            <Head title="AI Smart Assistant & Recommendations" />

            <div className="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                {/* Header */}
                <div className="mb-16 text-center">
                    <span className="px-4 py-1.5 rounded-full bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 text-xs font-black uppercase tracking-widest border border-indigo-100 dark:border-indigo-900/30">
                        🔮 Powered by BarberFlow AI
                    </span>
                    <h1 className="text-4xl md:text-6xl font-black text-gray-900 dark:text-white tracking-tighter mt-6">
                        AI Smart <span className="text-[var(--color-primary)]">Assistant</span>
                    </h1>
                    <p className="mt-4 text-lg text-gray-500 font-medium max-w-2xl mx-auto leading-relaxed">
                        Personalized barber matching, smart scheduling recommendations, and instant support assistant.
                    </p>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-12">
                    {/* Left Column: Recommendations */}
                    <div className="lg:col-span-2 space-y-12">
                        {/* 1. Recommended Barbers */}
                        <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-8">
                            <h2 className="text-2xl font-black text-gray-900 dark:text-white tracking-tight mb-6 flex items-center">
                                <span className="mr-3">💈</span> Recommended Barbers
                            </h2>
                            {barbers.length > 0 ? (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    {barbers.map((barberRec) => {
                                        const barberId = barberRec.entity_id;
                                        const meta = barberRec.metadata || {};
                                        return (
                                            <div key={barberRec.id} className="relative group overflow-hidden rounded-2xl border border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 p-6 hover:shadow-lg transition duration-300">
                                                <div className="absolute top-4 right-4 bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">
                                                    Score: {Math.round(barberRec.score * 100)}%
                                                </div>
                                                <div className="flex items-center space-x-4 mb-4">
                                                    <div className="w-12 h-12 rounded-full overflow-hidden bg-gray-200">
                                                        <img 
                                                            src={`https://ui-avatars.com/api/?name=${encodeURIComponent(meta.barber_name || 'Barber')}&size=128&background=002030&color=fff`} 
                                                            alt={meta.barber_name}
                                                            className="w-full h-full object-cover" 
                                                        />
                                                    </div>
                                                    <div>
                                                        <h3 className="font-bold text-gray-900 dark:text-white">{meta.barber_name}</h3>
                                                        <p className="text-xs text-gray-400 font-semibold">{meta.reason}</p>
                                                    </div>
                                                </div>
                                                <div className="flex items-center justify-between mt-6">
                                                    <div className="text-xs text-yellow-500 font-bold">
                                                        ⭐ {meta.avg_rating || '5.0'} / 5
                                                    </div>
                                                    <Link 
                                                        href={`/book/${barberId}`}
                                                        className="text-xs font-black uppercase tracking-widest text-[var(--color-primary)] hover:underline"
                                                    >
                                                        Book Barber →
                                                    </Link>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            ) : (
                                <p className="text-sm text-gray-400 font-medium italic">No barber recommendations generated yet. Book more appointments to help us tailor our picks!</p>
                            )}
                        </div>

                        {/* 2. Popular/Suggested Services */}
                        <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-8">
                            <h2 className="text-2xl font-black text-gray-900 dark:text-white tracking-tight mb-6 flex items-center">
                                <span className="mr-3">✂️</span> Suggested Services
                            </h2>
                            {services.length > 0 ? (
                                <div className="space-y-4">
                                    {services.map((svcRec) => {
                                        const meta = svcRec.metadata || {};
                                        return (
                                            <div key={svcRec.id} className="flex justify-between items-center p-5 rounded-2xl bg-gray-50/50 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-700">
                                                <div>
                                                    <h3 className="font-black text-gray-900 dark:text-white tracking-tight">{meta.service_name}</h3>
                                                    <p className="text-xs text-gray-400 font-semibold mt-1">{meta.reason}</p>
                                                </div>
                                                <div className="flex items-center space-x-6">
                                                    <div className="text-right">
                                                        <span className="text-lg font-black text-[var(--color-primary)]">${parseFloat(meta.price || 0).toFixed(2)}</span>
                                                        <div className="text-[10px] text-indigo-500 font-black uppercase tracking-widest mt-0.5">Match: {Math.round(svcRec.score * 100)}%</div>
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            ) : (
                                <p className="text-sm text-gray-400 font-medium italic">No service recommendations found. Check back later!</p>
                            )}
                        </div>

                        {/* 3. Recommended Booking Slots */}
                        <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 p-8">
                            <h2 className="text-2xl font-black text-gray-900 dark:text-white tracking-tight mb-6 flex items-center">
                                <span className="mr-3">📅</span> Smart Slot Suggestions
                            </h2>
                            {slots.length > 0 ? (
                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-6">
                                    {slots.map((slotRec) => {
                                        const meta = slotRec.metadata || {};
                                        return (
                                            <div key={slotRec.id} className="p-5 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-100/50 dark:border-indigo-900/20 text-center flex flex-col justify-between">
                                                <div>
                                                    <div className="text-xs font-black text-indigo-600 dark:text-indigo-400 uppercase tracking-widest mb-2">{meta.suggested_hour}</div>
                                                    <p className="text-sm font-bold text-gray-900 dark:text-white">{meta.date}</p>
                                                    <p className="text-[10px] text-gray-400 font-semibold mt-2">{meta.reason}</p>
                                                </div>
                                                <Link 
                                                    href="/barbers" 
                                                    className="mt-4 bg-[var(--color-primary)] text-white text-[10px] font-black uppercase tracking-widest py-2 rounded-xl block hover:bg-[#002030] transition duration-300"
                                                >
                                                    Book Slot
                                                </Link>
                                            </div>
                                        );
                                    })}
                                </div>
                            ) : (
                                <p className="text-sm text-gray-400 font-medium italic">No schedule slot suggestions available.</p>
                            )}
                        </div>
                    </div>

                    {/* Right Column: AI Chatbot Assistant */}
                    <div className="lg:col-span-1">
                        <div className="bg-white dark:bg-gray-800 rounded-[2.5rem] shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden h-[600px] flex flex-col justify-between sticky top-8">
                            {/* Chat Header */}
                            <div className="p-6 border-b border-gray-100 dark:border-gray-700 bg-indigo-50/20 dark:bg-indigo-950/10 flex items-center space-x-3">
                                <span className="text-2xl animate-pulse">🤖</span>
                                <div>
                                    <h3 className="font-black text-gray-900 dark:text-white tracking-tight leading-none mb-1">AI Concierge</h3>
                                    <div className="flex items-center space-x-1.5">
                                        <span className="w-2 h-2 rounded-full bg-green-500 animate-ping"></span>
                                        <span className="text-[9px] font-black text-green-500 uppercase tracking-widest">Active Assistant</span>
                                    </div>
                                </div>
                            </div>

                            {/* Chat Messages */}
                            <div className="flex-1 p-6 overflow-y-auto space-y-4">
                                {messages.map((msg, index) => (
                                    <div key={index} className={`flex ${msg.sender === 'user' ? 'justify-end' : 'justify-start'}`}>
                                        <div className={`max-w-[85%] rounded-2xl px-4 py-3 text-sm font-medium ${
                                            msg.sender === 'user' 
                                                ? 'bg-[var(--color-primary)] text-white rounded-tr-none' 
                                                : 'bg-gray-100 dark:bg-gray-900/50 text-gray-800 dark:text-gray-200 rounded-tl-none'
                                        }`}>
                                            <p className="leading-relaxed">{msg.text}</p>
                                            {msg.intent && (
                                                <span className="inline-block mt-2 text-[8px] font-black uppercase tracking-widest text-indigo-500">
                                                    Matched Intent: {msg.intent.replace('_', ' ')}
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                ))}
                                {loading && (
                                    <div className="flex justify-start">
                                        <div className="bg-gray-100 dark:bg-gray-900/50 text-gray-400 rounded-2xl rounded-tl-none px-4 py-3 text-sm flex items-center space-x-1.5">
                                            <span className="w-2 h-2 rounded-full bg-gray-400 animate-bounce"></span>
                                            <span className="w-2 h-2 rounded-full bg-gray-400 animate-bounce delay-75"></span>
                                            <span className="w-2 h-2 rounded-full bg-gray-400 animate-bounce delay-150"></span>
                                        </div>
                                    </div>
                                )}
                            </div>

                            {/* Chat Input */}
                            <form onSubmit={handleSendMessage} className="p-6 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/20">
                                <div className="relative">
                                    <input 
                                        type="text" 
                                        value={input}
                                        onChange={(e) => setInput(e.target.value)}
                                        placeholder="Ask a question..."
                                        disabled={loading}
                                        className="w-full pl-5 pr-12 py-3.5 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm"
                                    />
                                    <button 
                                        type="submit"
                                        disabled={loading || !input.trim()}
                                        className="absolute right-2.5 top-2 px-3 py-2 rounded-lg bg-[var(--color-primary)] text-white hover:bg-[#002030] disabled:bg-gray-300 dark:disabled:bg-gray-800 transition duration-300"
                                    >
                                        🚀
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </ClientLayout>
    );
}
