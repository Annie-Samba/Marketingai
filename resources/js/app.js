// resources/js/app.js
import './bootstrap';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import router from './router';
import App from './App.vue';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);
app.mount('#app');
javascript;
// resources/js/router/index.js
import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const routes = [
    {
        path: '/',
        redirect: '/dashboard',
    },
    {
        path: '/login',
        name: 'Login',
        component: () => import('@/pages/Login.vue'),
        meta: { guest: true },
    },
    {
        path: '/register',
        name: 'Register',
        component: () => import('@/pages/Register.vue'),
        meta: { guest: true },
    },
    {
        path: '/dashboard',
        name: 'Dashboard',
        component: () => import('@/pages/Dashboard.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/chat',
        name: 'Chat',
        component: () => import('@/pages/Chat.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/campaigns',
        name: 'Campaigns',
        component: () => import('@/pages/Campaigns.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/campaigns/:id',
        name: 'CampaignDetail',
        component: () => import('@/pages/CampaignDetail.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/reports',
        name: 'Reports',
        component: () => import('@/pages/Reports.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/recommendations',
        name: 'Recommendations',
        component: () => import('@/pages/Recommendations.vue'),
        meta: { requiresAuth: true },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to, from, next) => {
    const authStore = useAuthStore();

    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        next('/login');
    } else if (to.meta.guest && authStore.isAuthenticated) {
        next('/dashboard');
    } else {
        next();
    }
});

export default router;
