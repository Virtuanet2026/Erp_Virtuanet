<script setup>
import { ref, nextTick } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';

// 1. Array de consultas predefinidas 
const quickQueries = [
    "¿Cuáles son mis ventas de hoy?",
    "¿Qué productos tienen stock bajo?",
    "¿Quién es mi mejor cliente este mes?",
    "¿Cuál es mi margen de ganancia?",
    "Resume la actividad de hoy"
];

const messages = ref([]);
const newMessage = ref('');
const chatContainer = ref(null);
const isTyping = ref(false);

// 2. Función para enviar consulta (Manual o vía Chip)
const sendMessage = async (text = null) => {
    const messageContent = text || newMessage.value;
    if (!messageContent.trim()) return;

    // Agregar mensaje del usuario
    messages.value.push({ role: 'user', content: messageContent });
    newMessage.value = '';
    isTyping.value = true;

    // Aquí irá la llamada a tu API de IA más adelante
    // Por ahora simulamos una respuesta para ver el comportamiento
    setTimeout(() => {
        messages.value.push({ role: 'assistant', content: 'Analizando tus datos... (Función en desarrollo)' });
        isTyping.value = false;
        scrollToBottom();
    }, 1000);

    scrollToBottom();
};

const scrollToBottom = async () => {
    await nextTick();
    if (chatContainer.value) {
        chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
    }
};
</script>

<template>
    <div class="flex flex-col h-[500px] bg-white dark:bg-gray-800 rounded-lg shadow-xl border border-gray-200 dark:border-gray-700">
        <div class="p-4 border-b dark:border-gray-700 bg-gray-50 dark:bg-gray-900 rounded-t-lg">
            <h3 class="font-bold flex items-center gap-2 dark:text-white">
                <i class="pi pi-sparkles text-yellow-500"></i> Asistente IA
            </h3>
        </div>

        <div ref="chatContainer" class="flex-1 overflow-y-auto p-4 space-y-4">
            <div v-for="(msg, index) in messages" :key="index" 
                 :class="['max-w-[80%] p-3 rounded-lg', msg.role === 'user' ? 'ml-auto bg-blue-500 text-white' : 'bg-gray-100 dark:bg-gray-700 dark:text-gray-200']">
                {{ msg.content }}
            </div>

            <div v-if="messages.length === 0" class="flex flex-col gap-3 items-center justify-center h-full text-center">
                <p class="text-sm text-gray-500 mb-2">Haz una consulta rápida:</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <button v-for="query in quickQueries" :key="query"
                        @click="sendMessage(query)"
                        class="px-4 py-2 text-xs bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-300 border border-blue-200 dark:border-blue-800 rounded-full hover:bg-blue-100 dark:hover:bg-blue-800 transition-colors">
                        {{ query }}
                    </button>
                </div>
            </div>
        </div>

        <div class="p-4 border-t dark:border-gray-700">
            <div class="flex gap-2">
                <InputText v-model="newMessage" placeholder="Escribe tu duda..." class="flex-1" @keyup.enter="sendMessage()" />
                <Button icon="pi pi-send" @click="sendMessage()" />
            </div>
        </div>
    </div>
</template>