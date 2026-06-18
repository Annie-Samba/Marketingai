import { defineStore } from 'pinia';
import { ref, computed } from 'vue';

// Example Pinia store using Composition API style
export const useExampleStore = defineStore('example', () => {
    // State
    const count = ref(0);
    const name = ref('Laravel Marketing AI');

    // Getters
    const doubleCount = computed(() => count.value * 2);

    // Actions
    function increment() {
        count.value++;
    }

    function decrement() {
        count.value--;
    }

    function setName(newName: string) {
        name.value = newName;
    }

    return {
        count,
        name,
        doubleCount,
        increment,
        decrement,
        setName,
    };
});
