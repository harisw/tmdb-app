<script setup>
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { faBookmark, faEye, faHeart } from '@fortawesome/free-solid-svg-icons'
import { POSTER_PLACEHOLDER, onPosterError } from '../../utils/img.js'
import { useGeoLocation } from '../../Composables/useGeoLocation.js'
import BaseModal from './BaseModal.vue'
import CountrySelect from '../CountrySelect.vue'
import ForgotPasswordForm from '../ForgotPasswordForm.vue'

const props = defineProps({
    show: { type: Boolean, required: true },
    initialTab: { type: String, default: 'login' },
    prompt: { type: Object, default: null },
})
const emit = defineEmits(['close'])

const PROMPTS = {
    like: {
        icon: faHeart,
        heading: (name) => `Save ${name} to your likes`,
        reason: 'Sign in, and every title you like moves your home page closer to your taste.',
    },
    watchlist: {
        icon: faBookmark,
        heading: (name) => `Add ${name} to your watchlist`,
        reason: 'Sign in to keep a watchlist that’s there on every device you use.',
    },
    watched: {
        icon: faEye,
        heading: (name) => `Mark ${name} as watched`,
        reason: 'Sign in to track what you’ve seen. Your home page stops suggesting titles you’ve watched.',
    },
}

const pitch = computed(() => {
    const copy = PROMPTS[props.prompt?.action]
    return copy && props.prompt.name ? { ...copy, heading: copy.heading(props.prompt.name) } : null
})
const showsPitch = computed(() => pitch.value && activeTab.value !== 'forgot')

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
    <BaseModal
        :show="show"
        :label="showsPitch ? '' : 'Account'"
        :labelledby="showsPitch ? 'auth-pitch-heading' : ''"
        @close="emit('close')"
    >
        <template #default>
            <div>
                <div v-if="showsPitch" class="flex items-start gap-5 px-6 pt-7 pr-12">
                    <div class="relative shrink-0">
                        <img
                            :src="prompt.poster || POSTER_PLACEHOLDER"
                            alt=""
                            width="64"
                            height="96"
                            class="h-24 w-16 rounded-md object-cover shadow-[0_10px_24px_-8px_rgb(0_0_0/0.8)] ring-1 ring-white/10"
                            @error="onPosterError"
                        />
                        <span
                            class="absolute -right-2.5 -bottom-2.5 grid size-8 place-items-center rounded-full bg-madder text-sm text-white ring-4 ring-licorice transition duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] delay-150 starting:scale-50 starting:opacity-0 motion-reduce:transition-none"
                            aria-hidden="true"
                        >
                            <FontAwesomeIcon :icon="pitch.icon" />
                        </span>
                    </div>
                    <div class="min-w-0 pt-1">
                        <h2
                            id="auth-pitch-heading"
                            class="line-clamp-3 text-lg leading-snug font-semibold text-balance text-white"
                        >
                            {{ pitch.heading }}
                        </h2>
                        <p class="mt-2 text-sm leading-relaxed text-white/70">{{ pitch.reason }}</p>
                    </div>
                </div>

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
