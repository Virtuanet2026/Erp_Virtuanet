<script setup>
import { ref, computed, nextTick, onMounted, watch } from 'vue'
import axios from 'axios'
import { useTheme } from '@/composables/useTheme'
import { marked } from 'marked'

// Configurar marked
marked.setOptions({
  breaks: true,
  gfm: true
})

// Estado reactivo
const isOpen = ref(false)
const messages = ref([])
const inputMessage = ref('')
const isLoading = ref(false)
const chatContainer = ref(null)

// Composable de tema
const { isDark } = useTheme()

// Constante para localStorage
const STORAGE_KEY = 'erp_ai_chat_history'

// Toggle abrir/cerrar chat
const toggleChat = () => {
  isOpen.value = !isOpen.value
  if (isOpen.value) {
    nextTick(() => scrollToBottom())
  }
}

// Enviar mensaje
const sendMessage = async () => {
  if (!inputMessage.value.trim() || isLoading.value) return

  // 1. Agregar mensaje del usuario
  const userMessage = {
    role: 'user',
    content: inputMessage.value,
    timestamp: new Date().toISOString()
  }
  messages.value.push(userMessage)
  
  // 2. Guardar el contenido del mensaje y limpiar input
  const messageText = inputMessage.value
  inputMessage.value = ''
  
  // 3. Scroll al final
  await nextTick()
  scrollToBottom()
  
  // 4. Mostrar loading
  isLoading.value = true
  
  try {
    // 5. Preparar historial (últimos 10 mensajes, excluyendo el actual)
    const history = messages.value
      .slice(-11, -1) // Últimos 10 mensajes antes del actual
      .filter(m => m.role !== 'system')
      .map(m => ({ role: m.role, content: m.content }))
    
    // 6. Llamar al endpoint
    const response = await axios.post('/ai/chat', {
      message: messageText,
      history: history
    }, {
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      }
    })
    
    // 7. Agregar respuesta de la IA
    messages.value.push({
      role: 'assistant',
      content: response.data.message,
      timestamp: new Date().toISOString()
    })
    
    // 8. Scroll al final
    await nextTick()
    scrollToBottom()
    
  } catch (error) {
    console.error('Error al enviar mensaje:', error)
    
    // Mostrar error al usuario
    messages.value.push({
      role: 'assistant',
      content: 'Lo siento, ocurrió un error al procesar tu mensaje. Por favor intenta de nuevo.',
      timestamp: new Date().toISOString(),
      isError: true
    })
  } finally {
    isLoading.value = false
  }
}

// Scroll automático
const scrollToBottom = () => {
  if (chatContainer.value) {
    chatContainer.value.scrollTop = chatContainer.value.scrollHeight
  }
}

// Cargar historial
const loadHistory = () => {
  try {
    const stored = localStorage.getItem(STORAGE_KEY)
    if (stored) {
      messages.value = JSON.parse(stored)
    }
  } catch (error) {
    console.error('Error cargando historial:', error)
  }
}

// Guardar historial
const saveHistory = () => {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(messages.value))
  } catch (error) {
    console.error('Error guardando historial:', error)
  }
}

// Limpiar conversación
const clearHistory = () => {
  if (confirm('¿Estás seguro de que deseas limpiar la conversación?')) {
    messages.value = []
    saveHistory()
  }
}

// Cargar historial al montar
onMounted(() => {
  loadHistory()
  
  // Mensaje de bienvenida si está vacío
  if (messages.value.length === 0) {
    messages.value.push({
      role: 'assistant',
      content: '¡Hola! Soy tu asistente virtual del ERP. ¿En qué puedo ayudarte hoy?',
      timestamp: new Date().toISOString()
    })
  }
})

// Auto-guardar cuando cambien los mensajes
watch(messages, () => {
  saveHistory()
}, { deep: true })

// Renderizar Markdown
const renderMarkdown = (text) => {
  return marked(text)
}
</script>

<template>
  <div>
    <!-- Botón Flotante -->
    <Transition name="fade">
      <button
        v-if="!isOpen"
        @click="toggleChat"
        class="fixed bottom-6 right-6 w-14 h-14 bg-gradient-to-r from-blue-600 to-indigo-600 
               text-white rounded-full shadow-lg hover:scale-110 transition-transform 
               duration-200 flex items-center justify-center z-50"
        title="Abrir chat con IA"
      >
        <!-- Ícono Robot -->
        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        </svg>
      </button>
    </Transition>

    <!-- Panel de Chat -->
    <Transition name="slide-up">
      <div
        v-if="isOpen"
        class="fixed bottom-24 right-6 w-96 h-[600px] bg-white dark:bg-gray-800 
               border border-gray-200 dark:border-gray-700 rounded-xl shadow-2xl z-50
               flex flex-col md:bottom-24 md:right-6 md:w-96 md:h-[600px] md:rounded-xl
               max-md:inset-0 max-md:w-full max-md:h-full max-md:rounded-none"
      >
        <!-- Header -->
        <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 bg-gradient-to-r from-purple-600 to-pink-600 rounded-full flex items-center justify-center">
              <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                      d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
              </svg>
            </div>
            <h3 class="font-semibold text-gray-900 dark:text-gray-100">Asistente Virtual</h3>
          </div>
          
          <div class="flex gap-2">
            <!-- Botón Limpiar -->
            <button
              @click="clearHistory"
              class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
              title="Limpiar conversación"
            >
              <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
            </button>
            
            <!-- Botón Cerrar -->
            <button
              @click="toggleChat"
              class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
              title="Cerrar chat"
            >
              <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Área de Mensajes -->
        <div
          ref="chatContainer"
          class="flex-1 overflow-y-auto p-4 space-y-4"
        >
          <!-- Mensaje  -->
          <div
            v-for="(message, index) in messages"
            :key="index"
            :class="message.role === 'user' ? 'flex justify-end' : 'flex justify-start'"
          >
            <!-- Mensaje de Usuario -->
            <div
              v-if="message.role === 'user'"
              class="max-w-[80%] bg-blue-600 text-white px-4 py-2 rounded-xl"
            >
              {{ message.content }}
            </div>

            <!-- Mensaje de IA -->
            <div
              v-else
              class="flex gap-3 max-w-[80%]"
            >
              <div class="w-8 h-8 bg-gradient-to-r from-purple-600 to-pink-600 rounded-full flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                        d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
              </div>
              <div class="bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100 px-4 py-2 rounded-xl markdown-content">
                <div v-html="renderMarkdown(message.content)"></div>
              </div>
            </div>
          </div>

          <!-- Indicador "Escribiendo..." -->
          <div v-if="isLoading" class="flex justify-start">
            <div class="flex gap-3">
              <div class="w-8 h-8 bg-gradient-to-r from-purple-600 to-pink-600 rounded-full animate-pulse flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                        d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
              </div>
              <div class="bg-gray-100 dark:bg-gray-700 px-4 py-2 rounded-xl">
                <div class="flex gap-1">
                  <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"></span>
                  <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0.2s"></span>
                  <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0.4s"></span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Input de Mensaje -->
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
          <form @submit.prevent="sendMessage" class="flex gap-2">
            <input
              v-model="inputMessage"
              type="text"
              placeholder="Escribe tu mensaje..."
              class="flex-1 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 
                     bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100
                     focus:outline-none focus:ring-2 focus:ring-blue-500 text-base"
              :disabled="isLoading"
            />
            <button
              type="submit"
              :disabled="!inputMessage.trim() || isLoading"
              class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 
                     disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                      d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
              </svg>
            </button>
          </form>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
/* Transiciones */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.slide-up-enter-active,
.slide-up-leave-active {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.slide-up-enter-from {
  opacity: 0;
  transform: translateY(20px) scale(0.95);
}

.slide-up-leave-to {
  opacity: 0;
  transform: translateY(20px) scale(0.95);
}

/* Smooth scroll */
.overflow-y-auto {
  scroll-behavior: smooth;
}

/* Estilos para Markdown renderizado */
.markdown-content :deep(h1),
.markdown-content :deep(h2),
.markdown-content :deep(h3),
.markdown-content :deep(h4),
.markdown-content :deep(h5),
.markdown-content :deep(h6) {
  font-weight: 600;
  margin-top: 0.75rem;
  margin-bottom: 0.5rem;
  line-height: 1.25;
}

.markdown-content :deep(h1) { font-size: 1.5rem; }
.markdown-content :deep(h2) { font-size: 1.25rem; }
.markdown-content :deep(h3) { font-size: 1.125rem; }
.markdown-content :deep(h4) { font-size: 1rem; }

.markdown-content :deep(p) {
  margin-bottom: 0.5rem;
}

.markdown-content :deep(ul),
.markdown-content :deep(ol) {
  margin-left: 1.5rem;
  margin-bottom: 0.5rem;
}

.markdown-content :deep(li) {
  margin-bottom: 0.25rem;
}

.markdown-content :deep(strong) {
  font-weight: 700;
}

.markdown-content :deep(em) {
  font-style: italic;
}

.markdown-content :deep(code) {
  background-color: rgba(0, 0, 0, 0.1);
  padding: 0.125rem 0.25rem;
  border-radius: 0.25rem;
  font-size: 0.875rem;
  font-family: monospace;
}

.markdown-content :deep(pre) {
  background-color: rgba(0, 0, 0, 0.1);
  padding: 0.75rem;
  border-radius: 0.375rem;
  overflow-x: auto;
  margin-bottom: 0.5rem;
}

.markdown-content :deep(pre code) {
  background-color: transparent;
  padding: 0;
}

.markdown-content :deep(hr) {
  border-top: 1px solid rgba(0, 0, 0, 0.1);
  margin: 0.75rem 0;
}

.markdown-content :deep(blockquote) {
  border-left: 3px solid rgba(0, 0, 0, 0.2);
  padding-left: 1rem;
  margin-left: 0;
  color: rgba(0, 0, 0, 0.7);
}

.dark .markdown-content :deep(code) {
  background-color: rgba(255, 255, 255, 0.1);
}

.dark .markdown-content :deep(pre) {
  background-color: rgba(255, 255, 255, 0.1);
}

.dark .markdown-content :deep(hr) {
  border-top-color: rgba(255, 255, 255, 0.1);
}

.dark .markdown-content :deep(blockquote) {
  border-left-color: rgba(255, 255, 255, 0.2);
  color: rgba(255, 255, 255, 0.7);
}
</style>