<script setup>
import { computed, ref, useId } from 'vue'
import { askAboutResults, HttpStatusCode } from '../utils/api.js'
import { onPosterError } from '../utils/img.js'
import { button } from '../variants/button.js'

const SKELETON_ROWS = 4

const props = defineProps({
    filters: { type: Object, required: true },
})
defineEmits(['open'])

const headingId = useId()
const picks = ref(null)
const error = ref('')

const status = computed(() => {
    if (error.value) return ''
    if (!picks.value) return 'Reading the closest matches on Chill…'
    return picks.value.length
        ? 'Chosen by AI from the closest matches on Chill.'
        : 'None of the closest matches fit. Try asking for less at once.'
})

function pickMeta({ type, release_date: year, runtime }) {
    return [type === 'movie' ? 'Film' : 'TV', year, runtime].filter(Boolean).join(' · ')
}

async function ask() {
    picks.value = null
    error.value = ''

    try {
        picks.value = await askAboutResults(props.filters)
    } catch (failure) {
        error.value =
            failure.response?.status === HttpStatusCode.TooManyRequests
                ? 'Too many questions for now. Try again later.'
                : 'Picks are unavailable right now. Try again in a minute.'
    }
}

ask()
</script>

<template>
    <section
        :aria-labelledby="headingId"
        class="rounded-xl bg-licorice/90 p-4 text-white shadow-xl ring-1 ring-white/10 sm:p-6"
    >
        <div class="flex items-start justify-between gap-4">
            <h2 :id="headingId" class="text-lg font-semibold text-balance wrap-anywhere">
                Picks for “{{ filters.q }}”
            </h2>
            <slot name="actions" />
        </div>
        <p role="status" class="mt-1 text-sm text-white/60">{{ status }}</p>

        <div v-if="error" role="alert" class="flex flex-wrap items-center gap-4">
            <p>{{ error }}</p>
            <button type="button" :class="button({ intent: 'soft', size: 'md' })" @click="ask">Try again</button>
        </div>

        <ul v-else-if="!picks" class="mt-5 flex flex-col gap-5" aria-hidden="true">
            <li
                v-for="row in SKELETON_ROWS"
                :key="row"
                class="flex animate-pulse gap-4 motion-reduce:animate-none"
                :style="{ animationDelay: `${row * 150}ms` }"
            >
                <span class="aspect-[2/3] w-16 shrink-0 rounded-field bg-white/10"></span>
                <span class="flex flex-1 flex-col gap-2.5 pt-1">
                    <span class="h-4 w-2/5 rounded bg-white/10"></span>
                    <span class="h-3 w-1/4 rounded bg-white/10"></span>
                    <span class="h-3 w-11/12 rounded bg-white/10"></span>
                </span>
            </li>
        </ul>

        <ol v-else-if="picks.length" class="-mx-2 mt-3 flex flex-col gap-1">
            <li
                v-for="({ title, reason }, index) in picks"
                :key="title.id"
                class="relative flex gap-4 rounded-field p-2 transition-[opacity,translate] duration-300 ease-out hover:bg-white/5 active:bg-white/10 starting:translate-y-2 starting:opacity-0 motion-reduce:transition-none"
                :style="{ transitionDelay: `${index * 60}ms` }"
            >
                <img
                    :src="title.poster_path"
                    alt=""
                    class="aspect-[2/3] w-16 shrink-0 self-start rounded-field object-cover"
                    @error="onPosterError"
                />
                <div class="min-w-0">
                    <button
                        type="button"
                        class="cursor-pointer text-left font-semibold outline-none after:absolute after:inset-0 after:rounded-field focus-visible:after:outline-2 focus-visible:after:outline-glow-red"
                        @click="$emit('open', title)"
                    >
                        {{ title.name }}
                    </button>
                    <p class="text-sm text-white/60 tabular-nums">{{ pickMeta(title) }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-white/85">{{ reason }}</p>
                </div>
            </li>
        </ol>
    </section>
</template>
