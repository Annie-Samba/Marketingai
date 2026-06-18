// resources/js/stores/chat.js
import { defineStore } from 'pinia';
import axios from 'axios';

export const useChatStore = defineStore('chat', {
    state: () => ({
        conversations: [],
        currentConversation: null,
        messages: [],
        isLoading: false,
        suggestions: [
            'Show my best performing campaign',
            'How can I improve conversions?',
            'Generate a report for last month',
            "What's my average cost per acquisition?",
        ],
    }),

    actions: {
        async sendMessage(message, conversationId = null) {
            this.isLoading = true;

            // Optimistically add user message
            this.messages.push({
                role: 'user',
                content: message,
                created_at: new Date().toISOString(),
            });

            try {
                const response = await axios.post('/api/chat/message', {
                    message,
                    conversation_id: conversationId,
                });

                // Add assistant response
                this.messages.push({
                    role: 'assistant',
                    content: response.data.message,
                    sources: response.data.sources,
                    metadata: response.data.metadata,
                    created_at: new Date().toISOString(),
                });

                this.currentConversation = response.data.conversation_id;

                return response.data;
            } catch (error) {
                // Remove optimistic user message on error
                this.messages.pop();
                throw error;
            } finally {
                this.isLoading = false;
            }
        },

        async loadConversation(conversationId) {
            try {
                const response = await axios.get(
                    `/api/chat/conversations/${conversationId}`,
                );
                this.currentConversation = conversationId;
                this.messages = response.data.conversation.messages;
                return response.data.conversation;
            } catch (error) {
                console.error('Load conversation error:', error);
                throw error;
            }
        },

        async fetchConversations() {
            try {
                const response = await axios.get('/api/chat/conversations');
                this.conversations = response.data.data;
            } catch (error) {
                console.error('Fetch conversations error:', error);
            }
        },

        newConversation() {
            this.currentConversation = null;
            this.messages = [];
        },
    },
});
