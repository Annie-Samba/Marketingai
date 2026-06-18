<!-- resources/js/pages/Register.vue -->
<template>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>🤖 Create Account</h1>
                <p>Start optimizing your campaigns with AI</p>
            </div>

            <form @submit.prevent="handleRegister" class="auth-form">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        placeholder="John Doe"
                        :disabled="loading"
                    />
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        placeholder="your@email.com"
                        :disabled="loading"
                    />
                </div>

                <div class="form-group">
                    <label for="agency">Agency Name</label>
                    <input
                        id="agency"
                        v-model="form.agency_name"
                        type="text"
                        required
                        placeholder="Your Agency"
                        :disabled="loading"
                    />
                </div>

                <div class="form-group">
                    <label for="role">Role</label>
                    <select
                        id="role"
                        v-model="form.role"
                        required
                        :disabled="loading"
                    >
                        <option value="">Select your role</option>
                        <option value="Marketing Manager">
                            Marketing Manager
                        </option>
                        <option value="Digital Ad Specialist">
                            Digital Ad Specialist
                        </option>
                        <option value="Data Analyst">Data Analyst</option>
                        <option value="Creative Director">
                            Creative Director
                        </option>
                        <option value="Media Planner">Media Planner</option>
                        <option value="Account Executive">
                            Account Executive
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number (Optional)</label>
                    <input
                        id="phone"
                        v-model="form.phone"
                        type="tel"
                        placeholder="+254712345678"
                        :disabled="loading"
                    />
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        placeholder="••••••••"
                        minlength="8"
                        :disabled="loading"
                    />
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm Password</label>
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        required
                        placeholder="••••••••"
                        :disabled="loading"
                    />
                </div>

                <div v-if="error" class="error-message">
                    {{ error }}
                </div>

                <button type="submit" class="btn-primary" :disabled="loading">
                    {{ loading ? 'Creating account...' : 'Create Account' }}
                </button>
            </form>

            <div class="auth-footer">
                <p>
                    Already have an account?
                    <router-link to="/login">Sign in</router-link>
                </p>
            </div>
        </div>
    </div>
</template>

<script>
import { ref } from 'vue';
import { router as inertiaRouter } from '@inertiajs/vue3';
import { useAuthStore } from '@/stores/auth';

export default {
    name: 'Register',
    setup() {
        const authStore = useAuthStore();

        const form = ref({
            name: '',
            email: '',
            agency_name: '',
            role: '',
            phone: '',
            password: '',
            password_confirmation: '',
        });

        const loading = ref(false);
        const error = ref('');

        const handleRegister = async () => {
            if (form.value.password !== form.value.password_confirmation) {
                error.value = 'Passwords do not match';
                return;
            }

            loading.value = true;
            error.value = '';

            try {
                await authStore.register(form.value);
                inertiaRouter.visit('/dashboard');
            } catch (err) {
                error.value =
                    err.message || 'Registration failed. Please try again.';
            } finally {
                loading.value = false;
            }
        };

        return {
            form,
            loading,
            error,
            handleRegister,
        };
    },
};
</script>

<style scoped>
/* Same styles as Login.vue */
.auth-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 20px;
}

.auth-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    width: 100%;
    max-width: 500px;
    padding: 40px;
    max-height: 90vh;
    overflow-y: auto;
}

.auth-header {
    text-align: center;
    margin-bottom: 30px;
}

.auth-header h1 {
    font-size: 28px;
    margin-bottom: 10px;
    color: #1f2937;
}

.auth-header p {
    color: #6b7280;
    font-size: 14px;
}

.auth-form {
    margin-bottom: 24px;
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    color: #374151;
    font-size: 14px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.2s;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.error-message {
    padding: 12px;
    background: #fee;
    border: 1px solid #fcc;
    border-radius: 8px;
    color: #c00;
    font-size: 14px;
    margin-bottom: 16px;
}

.btn-primary {
    width: 100%;
    padding: 14px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
}

.btn-primary:hover:not(:disabled) {
    background: #1d4ed8;
}

.btn-primary:disabled {
    background: #9ca3af;
    cursor: not-allowed;
}

.auth-footer {
    text-align: center;
    padding-top: 20px;
    border-top: 1px solid #e5e7eb;
}

.auth-footer a {
    color: #2563eb;
    text-decoration: none;
    font-weight: 600;
}

.auth-footer a:hover {
    text-decoration: underline;
}
</style>
