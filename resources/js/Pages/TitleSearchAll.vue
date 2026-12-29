<template>
    <Head title="Search" />
    <AppLayout>
        <div class="flex flex-col gap-10">
            <form class="flex flex-col gap-6" @submit.prevent="submitSearch">
                <h1 class="text-3xl font-bold tracking-tight text-balance text-white md:text-4xl 2xl:text-5xl">
                    Search films and series
                </h1>
                <div class="max-w-3xl">
                    <label :for="questionId" class="mb-2 block text-sm font-medium text-white">
                        What do you want to watch?
                    </label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input
                            :id="questionId"
                            v-model="searchKey"
                            type="search"
                            maxlength="200"
                            placeholder="A title, a mood or a plot"
                            :class="field({ class: 'min-h-11 px-4 py-2 text-base' })"
                        />
                        <button
                            type="submit"
                            :class="button({ intent: 'primary', size: 'md', class: 'h-11 px-6' })"
                            :disabled="loading"
                        >
                            {{ resetting ? 'Searching…' : 'Search' }}
                        </button>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <MultiSelect
                        v-model="selectedGenres"
                        :options="genres"
                        track-by="slug"
                        display-by="name"
                        label="Genre"
                        placeholder="Any genre"
                    />
                    <MultiSelect
                        v-model="selectedLanguages"
                        :options="languages"
                        track-by="code"
                        display-by="name"
                        label="Language"
                        placeholder="Any language"
                    />
                    <MultiSelect
                        v-model="selectedTags"
                        :options="tags"
                        track-by="slug"
                        display-by="name"
                        label="Popular Tags"
                        placeholder="Any tag"
                    />
                </div>
            </form>

            <section v-if="!hasSearched" aria-labelledby="examples-heading">
                <h2 id="examples-heading" class="mb-3 text-lg font-semibold text-white">Searches to try</h2>
                <SearchExamples @pick="searchExample" />
            </section>

            <template v-else>
                <template v-if="canAsk && query.q && items.length && !resetting">
                    <SearchAnswer v-if="wantsPicks" class="max-w-3xl" :filters="query" @open="openModal" />
                    <div
                        v-else
                        class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-licorice/90 p-5 text-white ring-1 ring-white/10"
                    >
                        <p class="max-w-[60ch]">
                            Can't decide? Get up to five picks from these results, each with the reason it fits.
                        </p>
                        <button
                            type="button"
                            :class="button({ intent: 'soft', size: 'md' })"
                            @click="wantsPicks = true"
                        >
                            Pick the best matches
                        </button>
                    </div>
                </template>

                <p v-if="resetting" role="status" class="sr-only">Searching…</p>
                <TitleGrid title="Results" heading-tag="h2">
                    <template v-if="resetting">
                        <div
                            v-for="card in SKELETON_CARDS"
                            :key="card"
                            class="aspect-[2/3] animate-pulse rounded-xl bg-white/[0.06] motion-reduce:animate-none"
                            :style="{ animationDelay: `${(card % 5) * 120}ms` }"
                            aria-hidden="true"
                        ></div>
                    </template>
                    <TitleCard v-for="item in items" v-else :key="item.id" :on-click="openModal" :item="item" />
                </TitleGrid>
                <div v-show="!resetting" ref="sentinel" class="flex justify-center py-4 text-sm text-white/60">
                    <LoadingSpinner v-if="loading" text="Loading more" />
                    <p v-else-if="!items.length" class="text-base text-white/80">
                        No titles match. Remove a filter or describe it another way.
                    </p>
                    <p v-else-if="!hasMore">No more results</p>
                </div>
            </template>
        </div>
    </AppLayout>
    <TitleModal :show="showModal" :item="selectedItem" @close="closeModal" />
</template>

<script setup>
import { computed, ref, useId } from 'vue'
import { Head } from '@inertiajs/vue3'
import AppLayout from '../Layouts/AppLayout.vue'
import TitleModal from '../Components/Modals/TitleModal.vue'
import TitleCard from '../Components/TitleCard.vue'
import TitleGrid from '../Components/TitleGrid.vue'
import LoadingSpinner from '../Components/LoadingSpinner.vue'
import SearchAnswer from '../Components/SearchAnswer.vue'
import SearchExamples from '../Components/SearchExamples.vue'
import MultiSelect from '../Components/MultiSelect.vue'
import useInfiniteScroll from '../Composables/useInfiniteScroll.js'
import useModal from '../Composables/useModal.js'
import { field } from '../variants/field.js'
import { button } from '../variants/button.js'

const SKELETON_CARDS = 10

const props = defineProps({
    genres: { type: Array, default: () => [] },
    languages: { type: Array, default: () => [] },
    tags: { type: Array, default: () => [] },
    titles: { type: [Object, Array], default: null },
    filters: { type: Object, required: true },
    canAsk: { type: Boolean, default: false },
})
const { items, loading, resetting, sentinel, fetchItems, hasMore, query } = useInfiniteScroll({
    titles: () => props.titles,
})
const { openModal, closeModal, selectedItem, showModal } = useModal()

const questionId = useId()
const selectedLanguages = ref(props.filters.lang)
const selectedGenres = ref(props.filters.gen)
const selectedTags = ref(props.filters.tag)
const searchKey = ref(props.filters.q ?? '')
const wantsPicks = ref(false)
query.value = props.filters

const hasSearched = computed(
    () => resetting.value || items.value.length > 0 || Object.values(query.value).some((filter) => filter?.length)
)

function submitSearch() {
    wantsPicks.value = false
    query.value = {
        lang: selectedLanguages.value,
        gen: selectedGenres.value,
        tag: selectedTags.value,
        q: searchKey.value.trim(),
    }
    fetchItems(true)
}

function searchExample(example) {
    searchKey.value = example
    submitSearch()
}
</script>
