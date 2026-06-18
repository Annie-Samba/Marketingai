<!-- resources/js/App.vue -->
<template>
    <div id="app">
        <router-view />
    </div>
</template>

<script>
import { onMounted } from 'vue';
import { useAuthStore } from '@/stores/auth';

export default {
    name: 'App',
    setup() {
        const authStore = useAuthStore();

        onMounted(() => {
            // Initialize authentication on app load
            authStore.initializeAuth();
        });

        return {};
    },
};
</script>

<style>
/* Global Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family:
        -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen',
        'Ubuntu', 'Cantarell', 'Fira Sans', 'Droid Sans', 'Helvetica Neue',
        sans-serif;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    background: #f5f7fa;
    color: #1f2937;
}

#app {
    min-height: 100vh;
}

/* Utility Classes */
.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Scrollbar Styling */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
}

::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: #555;
}
</style>
