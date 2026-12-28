<script setup>
import { ref } from 'vue'
import LoadingSpinner from './LoadingSpinner.vue'
import { askAboutResults } from '../utils/api.js'
import { onPosterError } from '../utils/img.js'
import { button } from '../variants/button.js'

const props = defineProps({
    filters: { type: Object, required: true },
})
defineEmits(['open'])

const picks = ref(null)
const loading = ref(false)
const error = ref('')

async function ask() {
    loading.value = true
    error.value = ''

    try {
        picks.value = await askAboutResults(props.filters)
    } catch (failure) {
        error.value =
            failure.response?.status === 429
                ? "You've used today's questions. Try again tomorrow."
                : 'No recommendations right now. Try again in a minute.'
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <section aria-label="Best matches" class="mt-10 rounded-xl bg-licorice p-5 text-white ring-1 ring-white/5">
        <LoadingSpinner v-if="loading" text="Reading your results" />
        <template v-else-if="picks">
            <p v-if="!picks.length">None of these results fit closely.</p>
            <ol v-else class="flex flex-col gap-4">
                <li v-for="{ title, reason } in picks" :key="title.id" class="flex gap-4">
                    <img
                        :src="title.poster_path"
                        alt=""
                        class="aspect-[2/3] w-16 shrink-0 self-start rounded-field object-cover"
                        @error="onPosterError"
                    />
                    <div>
                        <button
                            type="button"
                            class="cursor-pointer text-left font-semibold hover:underline"
                            @click="$emit('open', title)"
                        >
                            {{ title.name }}
                        </button>
                        <p class="mt-1 text-sm text-white/70">{{ reason }}</p>
                    </div>
                </li>
            </ol>
        </template>
        <div v-else class="flex flex-wrap items-center gap-4">
            <button type="button" :class="button({ intent: 'primary', size: 'md' })" @click="ask">
                Pick the best matches
            </button>
            <p v-if="error" role="alert">{{ error }}</p>
        </div>
    </section>
</template>
