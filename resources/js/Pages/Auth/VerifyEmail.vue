<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { Mail } from 'lucide-vue-next'
import { button } from '../../variants/button.js'

const props = defineProps({
    email: { type: String, required: true },
    resendAvailableIn: { type: Number, required: true },
})

const page = usePage()
const form = useForm({})
const secondsLeft = ref(0)
let countdown = null

const sentMessage = computed(() => page.props.flash.message)
const resendLabel = computed(() => {
    if (form.processing) return 'Sending…'
    if (secondsLeft.value > 0) return `Resend in ${secondsLeft.value}s`
    return 'Resend email'
})

function startCountdown(seconds) {
    clearInterval(countdown)
    secondsLeft.value = seconds
    if (seconds <= 0) return
    countdown = setInterval(() => {
        secondsLeft.value -= 1
        if (secondsLeft.value <= 0) clearInterval(countdown)
    }, 1000)
}

watch(() => props.resendAvailableIn, startCountdown, { immediate: true })
onUnmounted(() => clearInterval(countdown))

const resend = () => {
    form.post('/email/verification-notification', { preserveScroll: true, preserveState: true })
}
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-licorice text-white px-4 py-12">
        <Head title="Verify your email" />
        <div class="w-full max-w-sm flex flex-col items-center gap-6 text-center">
            <div class="relative flex size-28 items-center justify-center" aria-hidden="true">
                <span
                    class="absolute inline-flex size-full rounded-full bg-madder/20 animate-ping motion-reduce:animate-none"
                ></span>
                <span
                    class="absolute inline-flex size-3/4 rounded-full bg-madder/15 animate-ping [animation-delay:0.4s] motion-reduce:animate-none"
                ></span>
                <span
                    class="relative z-10 flex size-16 items-center justify-center rounded-full border border-madder/40 bg-madder/20"
                >
                    <Mail class="size-8 text-madder" />
                </span>
            </div>

            <div class="space-y-2">
                <h1 class="text-2xl font-bold">Check your inbox</h1>
                <p class="text-sm leading-relaxed text-white/60">
                    We sent a verification link to
                    <span class="mt-1 block font-medium text-white">{{ email }}</span>
                </p>
                <p class="text-sm leading-relaxed text-white/60">Open it to activate your account.</p>
            </div>

            <div class="w-full space-y-3">
                <p v-if="form.errors.email" role="alert" class="text-xs text-red-400">{{ form.errors.email }}</p>
                <p v-else-if="sentMessage" role="status" class="text-xs text-white/70">{{ sentMessage }}</p>

                <button
                    type="button"
                    :disabled="form.processing || secondsLeft > 0"
                    :class="button({ intent: 'soft', size: 'md', class: 'w-full tabular-nums' })"
                    @click="resend"
                >
                    {{ resendLabel }}
                </button>

                <p class="text-xs text-white/50">
                    Wrong address?
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        class="cursor-pointer text-white underline decoration-madder decoration-2 underline-offset-4 hover:decoration-glow-red"
                    >
                        Sign out
                    </Link>
                    and register again.
                </p>
            </div>
        </div>
    </div>
</template>
