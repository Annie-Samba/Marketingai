<!-- resources/js/pages/Chat.vue -->
<template>
    <AppLayout>
        <div class="min-h-screen bg-gray-50">
            <!-- Page Header -->
            <div class="border-b border-gray-200 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">
                            Marketing Assistant
                        </h1>
                        <p class="mt-1 text-sm text-gray-500">
                            Ask me anything about your campaigns
                        </p>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div class="chat-container">
                    <!-- Sidebar -->
                    <div class="chat-sidebar">
                        <div class="sidebar-header">
                            <h2>Conversations</h2>
                            <button
                                @click="startNewChat"
                                class="btn-icon"
                                title="New Chat"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="2"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 4.5v15m7.5-7.5h-15"
                                    />
                                </svg>
                            </button>
                        </div>

                        <div class="conversation-list">
                            <div
                                v-for="conv in conversations"
                                :key="conv.id"
                                @click="loadConversation(conv.id)"
                                class="conversation-item"
                                :class="{
                                    active: currentConversation === conv.id,
                                }"
                            >
                                <div class="conv-title">
                                    {{ conv.title || 'New Conversation' }}
                                </div>
                                <div class="conv-time">
                                    {{ formatTime(conv.last_activity_at) }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Chat Area -->
                    <div class="chat-main">
                        <!-- Header -->
                        <div class="chat-header">
                            <h1>Marketing Assistant</h1>
                            <p class="subtitle">
                                Ask me anything about your campaigns
                            </p>
                        </div>

                        <!-- Messages -->
                        <div class="chat-messages" ref="messagesContainer">
                            <!-- Welcome Message -->
                            <div
                                v-if="messages.length === 0"
                                class="welcome-message"
                            >
                                <div class="welcome-icon">
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.5"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z"
                                        />
                                    </svg>
                                </div>
                                <h2>Hello! I'm your AI Marketing Assistant</h2>
                                <p>
                                    I can help you analyze campaigns, generate
                                    reports, and provide actionable
                                    recommendations.
                                </p>

                                <div class="quick-suggestions">
                                    <h3>Try asking:</h3>
                                    <button
                                        v-for="(
                                            suggestion, index
                                        ) in suggestions"
                                        :key="index"
                                        @click="sendSuggestion(suggestion)"
                                        class="suggestion-btn"
                                    >
                                        {{ suggestion }}
                                    </button>
                                </div>
                            </div>

                            <!-- Chat Messages -->
                            <div
                                v-for="(message, index) in messages"
                                :key="index"
                                class="message"
                                :class="message.role"
                            >
                                <div class="message-avatar">
                                    <svg
                                        v-if="message.role === 'user'"
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.5"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                                        />
                                    </svg>
                                    <svg
                                        v-else
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.5"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z"
                                        />
                                    </svg>
                                </div>

                                <div class="message-content">
                                    <div
                                        class="message-text"
                                        v-html="formatMessage(message.content)"
                                    ></div>

                                    <!-- Sources (FR-05) -->
                                    <div
                                        v-if="
                                            message.sources &&
                                            message.sources.length
                                        "
                                        class="message-sources"
                                    >
                                        <div class="sources-header">
                                            Sources:
                                        </div>
                                        <div class="sources-list">
                                            <span
                                                v-for="(
                                                    source, idx
                                                ) in message.sources"
                                                :key="idx"
                                                class="source-tag"
                                            >
                                                {{ source.type }}:
                                                {{
                                                    source.platform || source.id
                                                }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Response Time (NFR-01) -->
                                    <div
                                        v-if="message.metadata?.response_time"
                                        class="message-meta"
                                    >
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke-width="1.5"
                                            stroke="currentColor"
                                            class="meta-icon"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"
                                            />
                                        </svg>
                                        {{ message.metadata.response_time }}s
                                        <span
                                            v-if="
                                                message.metadata.response_time >
                                                3
                                            "
                                            class="slow-warning"
                                        >
                                            (slower than target)
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Loading Indicator -->
                            <div v-if="isLoading" class="message assistant">
                                <div class="message-avatar">
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.5"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z"
                                        />
                                    </svg>
                                </div>
                                <div class="message-content">
                                    <div class="typing-indicator">
                                        <span></span>
                                        <span></span>
                                        <span></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Input Area -->
                        <div class="chat-input-area">
                            <form
                                @submit.prevent="handleSendMessage"
                                class="chat-input-form"
                            >
                                <textarea
                                    v-model="messageInput"
                                    @keydown.enter.exact.prevent="
                                        handleSendMessage
                                    "
                                    placeholder="Type your message... (Press Enter to send, Shift+Enter for new line)"
                                    rows="1"
                                    class="chat-input"
                                    :disabled="isLoading"
                                    ref="messageTextarea"
                                ></textarea>
                                <button
                                    type="submit"
                                    class="send-button"
                                    :disabled="
                                        !messageInput.trim() || isLoading
                                    "
                                >
                                    <svg
                                        v-if="!isLoading"
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.5"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"
                                        />
                                    </svg>
                                    <span v-else class="spinner"></span>
                                </button>
                            </form>
                            <div class="input-hint">
                                <strong>Tip:</strong> Ask about campaign
                                performance, ROI analysis, or request
                                recommendations
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script>
import { ref, computed, onMounted, nextTick, watch } from 'vue';
import { useChatStore } from '@/stores/chat';
import { marked } from 'marked'; // For markdown formatting
import AppLayout from '@/layouts/AppLayout.vue';

export default {
    name: 'Chat',
    components: {
        AppLayout,
    },
    setup() {
        const chatStore = useChatStore();
        const messageInput = ref('');
        const messagesContainer = ref(null);
        const messageTextarea = ref(null);

        const messages = computed(() => chatStore.messages);
        const conversations = computed(() => chatStore.conversations);
        const currentConversation = computed(
            () => chatStore.currentConversation,
        );
        const isLoading = computed(() => chatStore.isLoading);
        const suggestions = computed(() => chatStore.suggestions);

        const handleSendMessage = async () => {
            const message = messageInput.value.trim();

            if (!message || isLoading.value) return;

            try {
                await chatStore.sendMessage(message, currentConversation.value);
                messageInput.value = '';
                scrollToBottom();
            } catch (error) {
                console.error('Send message error:', error);
                alert(error.message || 'Failed to send message');
            }
        };

        const sendSuggestion = (suggestion) => {
            messageInput.value = suggestion;
            handleSendMessage();
        };

        const startNewChat = () => {
            chatStore.newConversation();
            messageInput.value = '';
        };

        const loadConversation = async (id) => {
            try {
                await chatStore.loadConversation(id);
                scrollToBottom();
            } catch (error) {
                console.error('Load conversation error:', error);
            }
        };

        const formatMessage = (content) => {
            // Convert markdown to HTML
            return marked.parse(content);
        };

        const formatTime = (timestamp) => {
            const date = new Date(timestamp);
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);
            const diffHours = Math.floor(diffMs / 3600000);
            const diffDays = Math.floor(diffMs / 86400000);

            if (diffMins < 1) return 'Just now';
            if (diffMins < 60) return `${diffMins}m ago`;
            if (diffHours < 24) return `${diffHours}h ago`;
            if (diffDays < 7) return `${diffDays}d ago`;
            return date.toLocaleDateString();
        };

        const scrollToBottom = () => {
            nextTick(() => {
                if (messagesContainer.value) {
                    messagesContainer.value.scrollTop =
                        messagesContainer.value.scrollHeight;
                }
            });
        };

        // Auto-resize textarea
        watch(messageInput, () => {
            if (messageTextarea.value) {
                messageTextarea.value.style.height = 'auto';
                messageTextarea.value.style.height =
                    messageTextarea.value.scrollHeight + 'px';
            }
        });

        onMounted(() => {
            chatStore.fetchConversations();
            scrollToBottom();
        });

        return {
            messageInput,
            messages,
            conversations,
            currentConversation,
            isLoading,
            suggestions,
            messagesContainer,
            messageTextarea,
            handleSendMessage,
            sendSuggestion,
            startNewChat,
            loadConversation,
            formatMessage,
            formatTime,
        };
    },
};
</script>

<style scoped>
.chat-container {
    display: flex;
    height: calc(100vh - 240px);
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow:
        0 1px 3px 0 rgb(0 0 0 / 0.1),
        0 1px 2px -1px rgb(0 0 0 / 0.1);
    border: 1px solid #e5e7eb;
}

/* Sidebar */
.chat-sidebar {
    width: 320px;
    background: white;
    border-right: 1px solid #e5e7eb;
    display: flex;
    flex-direction: column;
}

.sidebar-header {
    padding: 24px;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.sidebar-header h2 {
    font-size: 18px;
    font-weight: 600;
    margin: 0;
    color: #111827;
}

.btn-icon {
    background: #3b82f6;
    color: white;
    border: none;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.btn-icon svg {
    width: 18px;
    height: 18px;
}

.btn-icon:hover {
    background: #2563eb;
    transform: translateY(-1px);
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
}

.conversation-list {
    flex: 1;
    overflow-y: auto;
    padding: 8px;
}

.conversation-item {
    padding: 16px;
    margin-bottom: 4px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s;
}

.conversation-item:hover {
    background: #f3f4f6;
}

.conversation-item.active {
    background: #eff6ff;
    border-left: 3px solid #3b82f6;
}

.conv-title {
    font-weight: 500;
    font-size: 14px;
    margin-bottom: 4px;
    color: #111827;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.conv-time {
    font-size: 12px;
    color: #6b7280;
}

/* Main Chat */
.chat-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #f9fafb;
}

/* Messages */
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 32px;
    background: #f9fafb;
}

.welcome-message {
    text-align: center;
    max-width: 600px;
    margin: 80px auto;
}

.welcome-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto 24px;
    background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 10px 25px -5px rgb(59 130 246 / 0.3);
}

.welcome-icon svg {
    width: 48px;
    height: 48px;
    color: white;
}

.welcome-message h2 {
    font-size: 28px;
    font-weight: 700;
    margin-bottom: 12px;
    color: #111827;
}

.welcome-message > p {
    color: #6b7280;
    margin-bottom: 40px;
    font-size: 16px;
}

.quick-suggestions {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1);
    border: 1px solid #e5e7eb;
}

.quick-suggestions h3 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 16px;
    color: #111827;
    text-align: left;
}

.suggestion-btn {
    display: block;
    width: 100%;
    padding: 14px 18px;
    margin-bottom: 10px;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    cursor: pointer;
    text-align: left;
    transition: all 0.2s;
    font-size: 14px;
    color: #374151;
}

.suggestion-btn:hover {
    background: #3b82f6;
    color: white;
    border-color: #3b82f6;
    transform: translateX(4px);
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
}

.suggestion-btn:last-child {
    margin-bottom: 0;
}

/* Message Bubbles */
.message {
    display: flex;
    margin-bottom: 24px;
    animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.message.user {
    flex-direction: row-reverse;
}

.message-avatar {
    width: 40px;
    height: 40px;
    margin: 0 12px;
    flex-shrink: 0;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.message-avatar svg {
    width: 24px;
    height: 24px;
}

.message.user .message-avatar {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
}

.message.user .message-avatar svg {
    color: white;
}

.message.assistant .message-avatar {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
}

.message.assistant .message-avatar svg {
    color: white;
}

.message-content {
    max-width: 70%;
    padding: 16px 20px;
    border-radius: 16px;
    box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
}

.message.user .message-content {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    color: white;
    border-radius: 16px 16px 4px 16px;
}

.message.assistant .message-content {
    background: white;
    border: 1px solid #e5e7eb;
    color: #111827;
    border-radius: 16px 16px 16px 4px;
}

.message-text {
    line-height: 1.6;
    word-wrap: break-word;
}

.message-text :deep(p) {
    margin: 0 0 12px 0;
}

.message-text :deep(p:last-child) {
    margin-bottom: 0;
}

.message-text :deep(ul),
.message-text :deep(ol) {
    margin: 8px 0;
    padding-left: 24px;
}

.message-text :deep(code) {
    background: rgba(0, 0, 0, 0.05);
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.9em;
}

.message.user .message-text :deep(code) {
    background: rgba(255, 255, 255, 0.2);
}

.message-sources {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #e5e7eb;
    font-size: 13px;
}

.message.user .message-sources {
    border-top-color: rgba(255, 255, 255, 0.3);
}

.sources-header {
    font-weight: 600;
    margin-bottom: 8px;
    color: #374151;
}

.message.user .sources-header {
    color: rgba(255, 255, 255, 0.9);
}

.sources-list {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.source-tag {
    display: inline-block;
    padding: 4px 10px;
    background: #eff6ff;
    color: #1e40af;
    border-radius: 12px;
    font-size: 12px;
}

.message.user .source-tag {
    background: rgba(255, 255, 255, 0.2);
    color: white;
}

.message-meta {
    margin-top: 8px;
    font-size: 12px;
    color: #6b7280;
    display: flex;
    align-items: center;
    gap: 4px;
}

.message.user .message-meta {
    color: rgba(255, 255, 255, 0.8);
}

.meta-icon {
    width: 14px;
    height: 14px;
}

.slow-warning {
    color: #dc2626;
    font-weight: 600;
}

.message.user .slow-warning {
    color: #fef3c7;
}

/* Typing Indicator */
.typing-indicator {
    display: flex;
    gap: 4px;
    padding: 4px 0;
}

.typing-indicator span {
    width: 8px;
    height: 8px;
    background: #9ca3af;
    border-radius: 50%;
    animation: typing 1.4s infinite;
}

.typing-indicator span:nth-child(2) {
    animation-delay: 0.2s;
}

.typing-indicator span:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typing {
    0%,
    60%,
    100% {
        transform: translateY(0);
        opacity: 0.5;
    }
    30% {
        transform: translateY(-8px);
        opacity: 1;
    }
}

/* Input Area */
.chat-input-area {
    padding: 20px 24px;
    border-top: 1px solid #e5e7eb;
    background: white;
}

.chat-input-form {
    display: flex;
    gap: 12px;
    align-items: flex-end;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 12px;
    transition: all 0.2s;
}

.chat-input-form:focus-within {
    border-color: #3b82f6;
    background: white;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.chat-input {
    flex: 1;
    padding: 8px 12px;
    border: none;
    background: transparent;
    font-size: 14px;
    resize: none;
    max-height: 120px;
    overflow-y: auto;
    font-family: inherit;
    color: #111827;
}

.chat-input:focus {
    outline: none;
}

.chat-input::placeholder {
    color: #9ca3af;
}

.chat-input:disabled {
    cursor: not-allowed;
    opacity: 0.5;
}

.send-button {
    padding: 10px;
    background: #3b82f6;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s;
    min-width: 44px;
    min-height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.send-button svg {
    width: 20px;
    height: 20px;
}

.send-button:hover:not(:disabled) {
    background: #2563eb;
    transform: translateY(-1px);
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
}

.send-button:disabled {
    background: #d1d5db;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.input-hint {
    margin-top: 12px;
    font-size: 12px;
    color: #6b7280;
    text-align: center;
}

.input-hint strong {
    color: #374151;
    font-weight: 600;
}

.spinner {
    display: inline-block;
    width: 18px;
    height: 18px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-top-color: white;
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* Scrollbar Styling */
.chat-messages::-webkit-scrollbar,
.conversation-list::-webkit-scrollbar,
.chat-input::-webkit-scrollbar {
    width: 6px;
}

.chat-messages::-webkit-scrollbar-track,
.conversation-list::-webkit-scrollbar-track,
.chat-input::-webkit-scrollbar-track {
    background: transparent;
}

.chat-messages::-webkit-scrollbar-thumb,
.conversation-list::-webkit-scrollbar-thumb,
.chat-input::-webkit-scrollbar-thumb {
    background: #d1d5db;
    border-radius: 3px;
}

.chat-messages::-webkit-scrollbar-thumb:hover,
.conversation-list::-webkit-scrollbar-thumb:hover,
.chat-input::-webkit-scrollbar-thumb:hover {
    background: #9ca3af;
}
</style>
