<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Demo Chat IA - VirtuaNet</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .typing-indicator span {
            animation: blink 1.4s infinite both;
        }
        .typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes blink {
            0%, 60%, 100% { opacity: 0; }
            30% { opacity: 1; }
        }
        .message-content {
            white-space: pre-wrap;
            word-break: break-word;
        }
        .chat-container {
            scrollbar-width: thin;
            scrollbar-color: #4B5563 #1F2937;
        }
        .chat-container::-webkit-scrollbar {
            width: 6px;
        }
        .chat-container::-webkit-scrollbar-track {
            background: #1F2937;
        }
        .chat-container::-webkit-scrollbar-thumb {
            background-color: #4B5563;
            border-radius: 3px;
        }
    </style>
</head>
<body class="bg-gray-900 min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-gray-800 border-b border-gray-700 px-6 py-4">
        <div class="max-w-4xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-blue-500 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-white font-semibold">Demo Chat IA</h1>
                    <p class="text-gray-400 text-sm">VirtuaNet ERP</p>
                </div>
            </div>
            <div id="status-indicator" class="flex items-center gap-2">
                <span class="w-2 h-2 bg-yellow-500 rounded-full animate-pulse"></span>
                <span class="text-gray-400 text-sm">Verificando conexión...</span>
            </div>
        </div>
    </header>

    <!-- Chat Container -->
    <main class="flex-1 flex flex-col max-w-4xl w-full mx-auto">
        <!-- Messages -->
        <div id="chat-messages" class="chat-container flex-1 overflow-y-auto p-6 space-y-4">
            <!-- Welcome message -->
            <div class="flex gap-3">
                <div class="w-8 h-8 bg-gradient-to-br from-purple-500 to-blue-500 rounded-lg flex-shrink-0 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div class="bg-gray-800 rounded-2xl rounded-tl-none px-4 py-3 max-w-[80%]">
                    <p class="text-gray-200 message-content">¡Hola! 👋 Soy el asistente de IA de VirtuaNet. Estoy aquí para ayudarte con consultas sobre el ERP: inventario, ventas, clientes, reportes y más.

<span class="text-gray-400 text-sm">Prueba preguntándome algo como:</span>
• ¿Cómo puedo ver mis ventas del mes?
• ¿Qué hago si un producto tiene stock bajo?
• ¿Cómo registro un nuevo cliente?</p>
                </div>
            </div>
        </div>

        <!-- Typing Indicator (hidden by default) -->
        <div id="typing-indicator" class="hidden px-6 pb-2">
            <div class="flex gap-3">
                <div class="w-8 h-8 bg-gradient-to-br from-purple-500 to-blue-500 rounded-lg flex-shrink-0 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div class="bg-gray-800 rounded-2xl rounded-tl-none px-4 py-3">
                    <div class="typing-indicator flex gap-1">
                        <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                        <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                        <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div id="quick-actions" class="px-6 pb-2">
            <div class="flex flex-wrap gap-2">
                <button onclick="sendQuickMessage('¿Cuáles son las funciones principales del ERP?')" 
                        class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-sm px-3 py-1.5 rounded-full border border-gray-700 transition-colors">
                    Funciones del ERP
                </button>
                <button onclick="sendQuickMessage('¿Cómo administro el inventario?')" 
                        class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-sm px-3 py-1.5 rounded-full border border-gray-700 transition-colors">
                    Inventario
                </button>
                <button onclick="sendQuickMessage('¿Cómo genero reportes de ventas?')" 
                        class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-sm px-3 py-1.5 rounded-full border border-gray-700 transition-colors">
                    Reportes
                </button>
                <button onclick="sendQuickMessage('¿Cómo registro una venta?')" 
                        class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-sm px-3 py-1.5 rounded-full border border-gray-700 transition-colors">
                    Ventas
                </button>
            </div>
        </div>

        <!-- Input Area -->
        <div class="p-6 bg-gray-800 border-t border-gray-700">
            <form id="chat-form" class="flex gap-3">
                <input type="text" 
                       id="message-input" 
                       placeholder="Escribe tu mensaje..." 
                       autocomplete="off"
                       class="flex-1 bg-gray-700 text-white placeholder-gray-400 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-purple-500 border border-gray-600">
                <button type="submit" 
                        id="send-button"
                        class="bg-gradient-to-r from-purple-500 to-blue-500 hover:from-purple-600 hover:to-blue-600 text-white px-6 py-3 rounded-xl font-medium transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2">
                    <span>Enviar</span>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </button>
            </form>
            <div class="mt-3 flex items-center justify-between">
                <button onclick="clearChat()" class="text-gray-500 hover:text-gray-400 text-sm flex items-center gap-1 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Limpiar chat
                </button>
                <span id="response-time" class="text-gray-500 text-sm"></span>
            </div>
        </div>
    </main>

    <script>
        const chatMessages = document.getElementById('chat-messages');
        const chatForm = document.getElementById('chat-form');
        const messageInput = document.getElementById('message-input');
        const sendButton = document.getElementById('send-button');
        const typingIndicator = document.getElementById('typing-indicator');
        const statusIndicator = document.getElementById('status-indicator');
        const quickActions = document.getElementById('quick-actions');
        const responseTimeEl = document.getElementById('response-time');

        let conversationHistory = [];
        let isLoading = false;

        // Check API health on load
        async function checkHealth() {
            try {
                const response = await fetch('/ai-demo/health');
                const data = await response.json();
                
                if (data.status === 'healthy') {
                    statusIndicator.innerHTML = `
                        <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                        <span class="text-green-400 text-sm">Conectado</span>
                    `;
                } else {
                    statusIndicator.innerHTML = `
                        <span class="w-2 h-2 bg-red-500 rounded-full"></span>
                        <span class="text-red-400 text-sm">Desconectado</span>
                    `;
                }
            } catch (e) {
                statusIndicator.innerHTML = `
                    <span class="w-2 h-2 bg-red-500 rounded-full"></span>
                    <span class="text-red-400 text-sm">Error de conexión</span>
                `;
            }
        }

        checkHealth();

        function addMessage(content, isUser = false) {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'flex gap-3' + (isUser ? ' justify-end' : '');
            
            if (isUser) {
                messageDiv.innerHTML = `
                    <div class="bg-purple-600 rounded-2xl rounded-tr-none px-4 py-3 max-w-[80%]">
                        <p class="text-white message-content">${escapeHtml(content)}</p>
                    </div>
                    <div class="w-8 h-8 bg-gray-600 rounded-lg flex-shrink-0 flex items-center justify-center">
                        <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                `;
            } else {
                messageDiv.innerHTML = `
                    <div class="w-8 h-8 bg-gradient-to-br from-purple-500 to-blue-500 rounded-lg flex-shrink-0 flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div class="bg-gray-800 rounded-2xl rounded-tl-none px-4 py-3 max-w-[80%]">
                        <p class="text-gray-200 message-content">${escapeHtml(content)}</p>
                    </div>
                `;
            }
            
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function setLoading(loading) {
            isLoading = loading;
            sendButton.disabled = loading;
            messageInput.disabled = loading;
            typingIndicator.classList.toggle('hidden', !loading);
            
            if (loading) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        }

        async function sendMessage(message) {
            if (!message.trim() || isLoading) return;

            // Hide quick actions after first message
            quickActions.classList.add('hidden');
            
            // Add user message to UI
            addMessage(message, true);
            conversationHistory.push({ role: 'user', content: message });
            
            messageInput.value = '';
            setLoading(true);
            responseTimeEl.textContent = '';

            try {
                const response = await fetch('/ai-demo/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        message: message,
                        history: conversationHistory.slice(-10), // Send last 10 messages
                    }),
                });

                const data = await response.json();

                if (data.success) {
                    addMessage(data.message);
                    conversationHistory.push({ role: 'assistant', content: data.message });
                    
                    if (data.response_time_ms) {
                        responseTimeEl.textContent = `Tiempo de respuesta: ${Math.round(data.response_time_ms)}ms`;
                    }
                } else {
                    addMessage('❌ Error: ' + (data.error || 'No se pudo obtener respuesta'));
                }
            } catch (error) {
                addMessage('❌ Error de conexión. Por favor, intenta de nuevo.');
                console.error('Error:', error);
            }

            setLoading(false);
            messageInput.focus();
        }

        function sendQuickMessage(message) {
            messageInput.value = message;
            sendMessage(message);
        }

        function clearChat() {
            // Keep only the welcome message
            while (chatMessages.children.length > 1) {
                chatMessages.removeChild(chatMessages.lastChild);
            }
            conversationHistory = [];
            quickActions.classList.remove('hidden');
            responseTimeEl.textContent = '';
        }

        chatForm.addEventListener('submit', (e) => {
            e.preventDefault();
            sendMessage(messageInput.value);
        });

        // Focus input on load
        messageInput.focus();
    </script>
</body>
</html>
