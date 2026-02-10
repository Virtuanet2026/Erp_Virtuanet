<script setup>
import { ref, nextTick } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import MarkdownIt from 'markdown-it';

// 1. Array de consultas predefinidas 
const quickQueries = [
    "¿Cuáles son mis ventas de hoy?",
    "¿Qué productos tienen stock bajo?",
    "¿Quién es mi mejor cliente este mes?",
    "¿Cuál es mi margen de ganancia?",
    "Resume la actividad de hoy"
];

const md = new MarkdownIt({
    html: true,
    linkify: true,
    typographer: true
});

const renderMarkdown = (content) => {
    return md.render(content);
};

const messages = ref([]);
const newMessage = ref('');
const chatContainer = ref(null);
const isTyping = ref(false);

// 2. Función para enviar consulta (Manual o vía Chip)
const sendMessage = async (text = null) => {
    const messageContent = text || newMessage.value;
    if (!messageContent.trim() || isTyping.value) return;

    messages.value.push({ role: 'user', content: messageContent });
    newMessage.value = '';
    isTyping.value = true;

    try {
        const response = await axios.post(route('ai.chat.send'), {
            message: messageContent
        });
        messages.value.push({ role: 'assistant', content: response.data.reply });
    } catch (error) {
        messages.value.push({ role: 'assistant', content: 'Error al conectar con la IA.' });
    } finally {
        isTyping.value = false;
        scrollToBottom();
    }
};

const scrollToBottom = async () => {
    await nextTick();
    setTimeout(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    }, 50);
};
// 3. Scroll automático al recibir nueva respuesta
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
                 :class="['max-w-[85%] p-3 rounded-lg', msg.role === 'user' ? 'ml-auto bg-blue-500 text-white' : 'bg-gray-100 dark:bg-gray-700 dark:text-gray-200 shadow-sm']">
                
                <div v-if="msg.role === 'assistant'" 
                     class="markdown-container shadow-none prose prose-sm dark:prose-invert max-w-none" 
                     v-html="renderMarkdown(msg.content)">
                </div>
                <div v-else class="whitespace-pre-wrap">
                    {{ msg.content }}
                </div>
            </div>

            <div v-if="isTyping" class="bg-gray-100 dark:bg-gray-700 p-3 rounded-lg max-w-[100px] flex gap-1 justify-center shadow-sm">
                <span class="animate-bounce">●</span>
                <span class="animate-bounce [animation-delay:0.2s]">●</span>
                <span class="animate-bounce [animation-delay:0.4s]">●</span>
            </div>

            <div v-if="messages.length === 0" class="flex flex-col gap-3 items-center justify-center h-full text-center">
                <p class="text-sm text-gray-500 mb-2">Haz una consulta rápida:</p>
                <div class="flex flex-wrap justify-center gap-2 max-w-lg">
                    <button v-for="query in quickQueries" :key="query"
                        @click="sendMessage(query)"
                        class="px-4 py-2 text-xs bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-300 border border-blue-200 dark:border-blue-800 rounded-full hover:bg-blue-100 dark:hover:bg-blue-800 transition-all duration-200 active:scale-95">
                        {{ query }}
                    </button>
                </div>
            </div>
        </div>

        <div class="p-4 border-t dark:border-gray-700">
            <div class="flex gap-2">
                <InputText 
                    v-model="newMessage" 
                    placeholder="Escribe tu duda..." 
                    class="flex-1" 
                    @keyup.enter="sendMessage()" 
                    :disabled="isTyping"
                />
                <Button 
                    icon="pi pi-send" 
                    @click="sendMessage()" 
                    :loading="isTyping"
                />
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Estilos para renderizar el Markdown correctamente sin afectar el resto del sitio */
.markdown-container :deep(ul) {
    list-style-type: disc;
    padding-left: 1.25rem;
    margin-top: 0.5rem;
    margin-bottom: 0.5rem;
}
.markdown-container :deep(ol) {
    list-style-type: decimal;
    padding-left: 1.25rem;
}
.markdown-container :deep(strong) {
    font-weight: 700;
    color: inherit;
}
.markdown-container :deep(p) {
    margin-bottom: 0.25rem;
}
</style>