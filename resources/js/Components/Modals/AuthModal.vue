<script setup>
import { ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { useGeoLocation } from '../../Composables/useGeoLocation.js'
import BaseModal from './BaseModal.vue'
import CountrySelect from '../CountrySelect.vue'
import ForgotPasswordForm from '../ForgotPasswordForm.vue'

const props = defineProps({
    show: { type: Boolean, required: true },
    initialTab: { type: String, default: 'login' },
})
const emit = defineEmits(['close'])

const activeTab = ref(props.initialTab)

const { prefillCountry } = useGeoLocation()

watch(
    () => props.show,
    (val) => {
        if (val) {
            activeTab.value = props.initialTab
        }
    }
)

watch(
    () => props.initialTab,
    (val) => {
        activeTab.value = val
    }
)

const loginForm = useForm({
    email: '',
    password: '',
    remember: false,
})

const registerForm = useForm({
    email: '',
    password: '',
    password_confirmation: '',
    country: '',
})

watch(
    () => props.show && activeTab.value === 'register',
    (showsRegister) => {
        if (showsRegister) {
            prefillCountry(registerForm)
        }
    },
    { immediate: true }
)

const submitLogin = () => {
    loginForm.post('/login', {
        onFinish: () => loginForm.reset('password'),
    })
}

const submitRegister = () => {
    registerForm.post('/register', {
        onError: () => registerForm.reset('password', 'password_confirmation'),
    })
}
</script>

<template>
    <BaseModal :show="show" label="Account" @close="emit('close')">
        <template #default>
            <div>
                <ForgotPasswordForm
                    v-if="activeTab === 'forgot'"
                    class="px-6 py-6"
                    :initial-email="loginForm.email"
                    @back="activeTab = 'login'"
                />

                <!-- Header tabs -->
                <div v-else class="flex items-center px-6 pt-6 pb-4">
                    <div class="flex gap-1 bg-white/5 rounded-lg p-1">
                        <button
                            class="px-4 py-1.5 text-sm font-medium rounded-md transition-colors cursor-pointer"
                            :class="activeTab === 'login' ? 'bg-madder text-white' : 'text-gray-400 hover:text-white'"
                            @click="activeTab = 'login'"
                        >
                            Sign in
                        </button>
                        <button
                            class="px-4 py-1.5 text-sm font-medium rounded-md transition-colors cursor-pointer"
                            :class="
                                activeTab === 'register' ? 'bg-madder text-white' : 'text-gray-400 hover:text-white'
                            "
                            @click="activeTab = 'register'"
                        >
                            Register
                        </button>
                    </div>
                </div>

                <!-- Login form -->
                <form v-if="activeTab === 'login'" class="px-6 pb-6 space-y-4" @submit.prevent="submitLogin">
                    <div>
                        <label for="login-email" class="block text-sm text-gray-400 mb-1">Email</label>
                        <input
                            id="login-email"
                            v-model="loginForm.email"
                            type="email"
                            required
                            class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-white text-sm placeholder-gray-600 focus:outline-none focus:border-madder"
                            placeholder="you@example.com"
                        />
                        <p v-if="loginForm.errors.email" class="text-red-400 text-xs mt-1">
                            {{ loginForm.errors.email }}
                        </p>
                    </div>

                    <div>
                        <div class="mb-1 flex items-baseline justify-between">
                            <label for="login-password" class="text-sm text-gray-400">Password</label>
                            <button
                                type="button"
                                class="text-xs text-gray-400 transition-colors hover:text-white cursor-pointer"
                                @click="activeTab = 'forgot'"
                            >
                                Forgot password?
                            </button>
                        </div>
                        <input
                            id="login-password"
                            v-model="loginForm.password"
                            type="password"
                            required
                            class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-white text-sm placeholder-gray-600 focus:outline-none focus:border-madder"
                            placeholder="••••••••"
                        />
                        <p v-if="loginForm.errors.password" class="text-red-400 text-xs mt-1">
                            {{ loginForm.errors.password }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            id="remember"
                            v-model="loginForm.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-white/20 bg-white/5 accent-madder"
                        />
                        <label for="remember" class="text-sm text-gray-400">Remember me</label>
                    </div>

                    <button
                        type="submit"
                        :disabled="loginForm.processing"
                        class="w-full py-2 bg-madder text-white text-sm font-medium rounded-lg hover:bg-red-800 transition-colors disabled:opacity-50 cursor-pointer"
                    >
                        {{ loginForm.processing ? 'Signing in…' : 'Sign in' }}
                    </button>

                    <div class="relative flex items-center gap-3">
                        <div class="flex-1 h-px bg-white/10"></div>
                        <span class="text-xs text-gray-600">or</span>
                        <div class="flex-1 h-px bg-white/10"></div>
                    </div>

                    <a
                        href="/auth/google"
                        class="w-full flex justify-center items-center gap-2 py-2 px-4 bg-white/5 border border-white/10 rounded-lg text-sm text-gray-300 hover:bg-white/10 transition-colors"
                    >
                        <img src="https://www.svgrepo.com/show/475656/google-color.svg" class="w-4 h-4" alt="" />
                        Continue with Google
                    </a>

                    <p class="text-center text-xs text-gray-600">
                        No account?
                        <button
                            type="button"
                            class="text-white underline decoration-madder decoration-2 underline-offset-4 hover:decoration-glow-red cursor-pointer"
                            @click="activeTab = 'register'"
                        >
                            Register here
                        </button>
                    </p>
                </form>

                <!-- Register form -->
                <form v-if="activeTab === 'register'" class="px-6 pb-6 space-y-4" @submit.prevent="submitRegister">
                    <div>
                        <label for="register-email" class="block text-sm text-gray-400 mb-1">Email</label>
                        <input
                            id="register-email"
                            v-model="registerForm.email"
                            type="email"
                            required
                            class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-white text-sm placeholder-gray-600 focus:outline-none focus:border-madder"
                            placeholder="you@example.com"
                        />
                        <p v-if="registerForm.errors.email" class="text-red-400 text-xs mt-1">
                            {{ registerForm.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label for="register-password" class="block text-sm text-gray-400 mb-1">Password</label>
                        <input
                            id="register-password"
                            v-model="registerForm.password"
                            type="password"
                            required
                            class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-white text-sm placeholder-gray-600 focus:outline-none focus:border-madder"
                            placeholder="••••••••"
                        />
                        <p v-if="registerForm.errors.password" class="text-red-400 text-xs mt-1">
                            {{ registerForm.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label for="register-password-confirmation" class="block text-sm text-gray-400 mb-1"
                            >Confirm Password</label
                        >
                        <input
                            id="register-password-confirmation"
                            v-model="registerForm.password_confirmation"
                            type="password"
                            required
                            class="w-full px-3 py-2 bg-white/5 border border-white/10 rounded-lg text-white text-sm placeholder-gray-600 focus:outline-none focus:border-madder"
                            placeholder="••••••••"
                        />
                    </div>

                    <div>
                        <label for="register-country" class="block text-sm text-gray-400 mb-1">Default Country</label>
                        <CountrySelect v-model="registerForm.country" input-id="register-country" />
                        <p v-if="registerForm.errors.country" class="text-red-400 text-xs mt-1">
                            {{ registerForm.errors.country }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="registerForm.processing"
                        class="w-full py-2 bg-madder text-white text-sm font-medium rounded-lg hover:bg-red-800 transition-colors disabled:opacity-50 cursor-pointer"
                    >
                        {{ registerForm.processing ? 'Creating account…' : 'Create account' }}
                    </button>

                    <p class="text-center text-xs text-gray-600">
                        Already have an account?
                        <button
                            type="button"
                            class="text-white underline decoration-madder decoration-2 underline-offset-4 hover:decoration-glow-red cursor-pointer"
                            @click="activeTab = 'login'"
                        >
                            Sign in
                        </button>
                    </p>
                </form>
            </div>
        </template>
    </BaseModal>
</template>
