<template>
    <Head title="Home" />
    <AppLayout>
        <div>
            <section
                class="mt-2 mb-16 grid items-center gap-10 md:mt-8 md:mb-24 lg:min-h-[calc(100svh-15rem)] lg:gap-14"
                :class="{ 'lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]': question || hasConstellation }"
            >
                <div class="max-w-xl">
                    <h1
                        class="text-4xl font-bold leading-[1.05] tracking-tight text-balance text-white md:text-5xl 2xl:text-7xl"
                    >
                        Describe what you feel like <span class="text-glow-red">watching</span>.
                    </h1>
                    <p v-if="canAsk" class="mt-5 max-w-[52ch] text-base leading-relaxed text-white/65 md:text-lg">
                        Name a mood, a plot, a decade or a streaming service. Chill picks up to five films and series
                        and tells you why each one fits. No account needed.
                    </p>
                    <p v-else class="mt-5 max-w-[52ch] text-base leading-relaxed text-white/65 md:text-lg">
                        Chill links every movie and series to its closest neighbours, and every link comes with a
                        reason: shared themes, cast, crew or overall feel.
                    </p>

                    <form class="mt-8 flex gap-2" @submit.prevent="submitSearch(q)">
                        <SearchInput
                            ref="searchInput"
                            v-model="q"
                            :debounce="400"
                            :min-length="2"
                            placeholder="Search a title or describe a mood"
                            :preserve-state="true"
                            :replace="false"
                            :search-on-enter="false"
                            @result-on-click="openModal"
                        />
                        <button type="submit" :class="button({ intent: 'primary', size: 'md', class: 'shrink-0' })">
                            {{ canAsk ? 'Get picks' : 'Search' }}
                        </button>
                    </form>
                    <SearchExamples class="mt-4" @pick="submitSearch" />
                    <p class="mt-3 hidden text-sm text-white/50 lg:block">
                        Press
                        <kbd class="rounded border border-white/20 px-1.5 py-0.5 font-sans text-xs text-white/70"
                            >/</kbd
                        >
                        to search
                    </p>

                    <p v-if="canOnboard" class="mt-8 text-base text-white/80">
                        Tell us a few titles you've loved and this page starts from your taste.
                        <Link href="/onboarding" class="font-semibold text-white underline-offset-4 hover:underline">
                            Pick your favourites
                        </Link>
                    </p>
                </div>

                <div
                    v-if="question"
                    ref="picksPanel"
                    class="flex scroll-mt-24 flex-col gap-3 lg:h-[max(32rem,calc(100svh-15rem))]"
                >
                    <SearchAnswer
                        :key="question"
                        :filters="{ q: question }"
                        class="min-h-0 overflow-y-auto"
                        @open="openModal"
                    >
                        <template #actions>
                            <button
                                type="button"
                                aria-label="Close picks"
                                :class="button({ circle: true, class: 'shrink-0' })"
                                @click="question = ''"
                            >
                                <X class="size-4" />
                            </button>
                        </template>
                    </SearchAnswer>
                    <Link
                        :href="`/search-all?q=${encodeURIComponent(question)}`"
                        class="shrink-0 self-start py-2 text-sm font-semibold text-white underline decoration-madder decoration-2 underline-offset-4 hover:decoration-glow-red"
                    >
                        See all results and filters
                    </Link>
                </div>
                <template v-else-if="hasConstellation">
                    <Constellation
                        class="hidden lg:block"
                        :constellation="constellation"
                        :shuffling="shuffling"
                        :busy-id="busyId"
                        @open="openNode"
                        @shuffle="shuffle"
                    />
                    <ConstellationThread
                        class="lg:hidden"
                        :constellation="constellation"
                        :shuffling="shuffling"
                        :busy-id="busyId"
                        @open="openNode"
                        @shuffle="shuffle"
                    />
                </template>
            </section>

            <TitleGrid :title="personalised ? 'Picked for you' : 'Popular now'" heading-tag="h2">
                <TitleCard v-for="item in items" :key="item.id" :on-click="openModal" :item="item" />
            </TitleGrid>

            <p v-if="!items.length && !loading" class="py-16 text-center text-sm text-white/60">
                No titles to show yet. Check back soon.
            </p>

            <div ref="sentinel" class="flex justify-center items-center py-6 text-white/60 text-sm">
                <LoadingSpinner v-if="loading" text="Loading more" :size="8" color="white" />
                <span v-else-if="items.length && !hasMore">No more results</span>
            </div>
        </div>
    </AppLayout>
    <TitleModal :show="showModal" :item="selectedItem" @close="closeModal" />
</template>

<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { X } from 'lucide-vue-next'
import AppLayout from '../Layouts/AppLayout.vue'
import TitleModal from '../Components/Modals/TitleModal.vue'
import TitleCard from '../Components/TitleCard.vue'
import LoadingSpinner from '../Components/LoadingSpinner.vue'
import SearchAnswer from '../Components/SearchAnswer.vue'
import SearchExamples from '../Components/SearchExamples.vue'
import SearchInput from '../Components/SearchInput.vue'
import Constellation from '../Components/Constellation.vue'
import ConstellationThread from '../Components/ConstellationThread.vue'
import useInfiniteScroll from '../Composables/useInfiniteScroll.js'
import useModal from '../Composables/useModal.js'
import TitleGrid from '../Components/TitleGrid.vue'
import { fetchTitle } from '../utils/api.js'
import { button } from '../variants/button.js'

const props = defineProps({
    titles: { type: Object },
    constellation: { type: Object, default: undefined },
    personalised: { type: Boolean, default: false },
    canAsk: { type: Boolean, default: false },
})

const { items, loading, sentinel, hasMore } = useInfiniteScroll({ titles: () => props.titles })
const { openModal, closeModal, selectedItem, showModal } = useModal()

const q = ref('')
const searchInput = ref(null)
const question = ref('')
const picksPanel = ref(null)
const shuffling = ref(false)
const busyId = ref(null)
let openRequestId = 0

const hasConstellation = computed(() => props.constellation !== null)
const page = usePage()
const canOnboard = computed(() => Boolean(page.props.auth.user) && !props.personalised)

async function submitSearch(text) {
    const trimmed = text.trim()
    if (!trimmed) return searchInput.value.focus()
    if (!props.canAsk) return searchInput.value.searchFor(trimmed)

    q.value = trimmed
    question.value = trimmed
    searchInput.value.dismiss()
    await nextTick()
    picksPanel.value.scrollIntoView({ block: 'nearest' })
}

function shuffle() {
    router.reload({
        only: ['constellation'],
        data: { seed: (props.constellation.seedIndex + 1) % props.constellation.seedCount },
        preserveUrl: true,
        onStart: () => (shuffling.value = true),
        onFinish: () => (shuffling.value = false),
    })
}

async function openNode(node) {
    const token = ++openRequestId
    busyId.value = node.id
    const title = await fetchTitle(node.id).catch(() => null)
    if (token !== openRequestId) return
    busyId.value = null
    if (title) {
        openModal(title)
    }
}

function focusSearchOnSlash(event) {
    if (event.key !== '/' || event.metaKey || event.ctrlKey || event.altKey || showModal.value) return
    const active = document.activeElement
    if (active?.tagName === 'INPUT' || active?.tagName === 'TEXTAREA' || active?.isContentEditable) return
    event.preventDefault()
    searchInput.value?.focus()
}

onMounted(() => window.addEventListener('keydown', focusSearchOnSlash))
onBeforeUnmount(() => window.removeEventListener('keydown', focusSearchOnSlash))
</script>
