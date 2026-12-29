<template>
    <div ref="root" class="w-full">
        <label v-if="label" :for="inputId" class="mb-2 block text-sm font-medium text-white">
            {{ label }}
            <span v-if="required" class="text-glow-red">*</span>
        </label>

        <div class="relative">
            <div
                :class="
                    field({
                        open: isOpen,
                        disabled,
                        state: error ? 'error' : 'default',
                        class: 'flex min-h-11 cursor-pointer items-center py-1.5 pr-10 pl-3',
                    })
                "
                @click="openDropdown"
            >
                <div class="flex flex-1 flex-wrap items-center gap-1.5">
                    <span
                        v-for="item in selectedItems"
                        :key="getItemValue(item)"
                        class="inline-flex items-center gap-1 rounded-full bg-madder py-1 pr-1 pl-3 text-sm text-white"
                    >
                        {{ getItemLabel(item) }}
                        <button
                            type="button"
                            :aria-label="`Remove ${getItemLabel(item)}`"
                            class="grid size-6 cursor-pointer place-items-center rounded-full transition-colors hover:bg-black/25 focus-visible:outline-2 focus-visible:outline-white"
                            :disabled="disabled"
                            @click.stop="removeItem(item)"
                        >
                            <X class="size-3.5" />
                        </button>
                    </span>
                    <input
                        :id="inputId"
                        ref="searchInput"
                        v-model="searchQuery"
                        type="text"
                        autocomplete="off"
                        :placeholder="selectedItems.length === 0 ? placeholder : ''"
                        class="min-w-24 flex-1 border-none bg-transparent py-1 text-sm outline-none placeholder:text-white/40"
                        :disabled="disabled"
                        @focus="openDropdown"
                        @keydown.down.prevent="navigateDown"
                        @keydown.up.prevent="navigateUp"
                        @keydown.enter.prevent="selectHighlighted"
                        @keydown.escape="closeDropdown"
                        @keydown.tab="closeDropdown"
                        @keydown.backspace="handleBackspace"
                    />
                </div>
                <ChevronDown
                    class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-white/50"
                />
            </div>

            <div
                v-if="isOpen"
                class="absolute inset-x-0 z-50 mt-1 max-h-60 animate-popover-in overflow-y-auto rounded-field border border-white/10 bg-base-200 py-1 text-base-content shadow-xl motion-reduce:animate-none"
            >
                <p v-if="filteredOptions.length === 0" class="p-3 text-center text-sm text-white/60">
                    {{ emptyText }}
                </p>
                <div
                    v-for="(option, index) in filteredOptions"
                    :key="getItemValue(option)"
                    :class="optionRow({ highlighted: index === highlightedIndex })"
                    @click="toggleOption(option)"
                    @mouseenter="highlightedIndex = index"
                >
                    <input
                        type="checkbox"
                        :checked="isSelected(option)"
                        :aria-label="getItemLabel(option)"
                        class="size-4 cursor-pointer accent-madder"
                        tabindex="-1"
                    />
                    <span class="text-sm">{{ getItemLabel(option) }}</span>
                </div>
            </div>
        </div>

        <p v-if="error" class="mt-1 text-sm text-glow-red">{{ error }}</p>
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { ChevronDown, X } from 'lucide-vue-next'
import { field } from '../variants/field.js'
import { tv } from '../variants/tv.js'

const optionRow = tv({
    base: 'flex min-h-11 cursor-pointer items-center gap-3 px-3',
    variants: { highlighted: { true: 'bg-white/10' } },
})

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    options: {
        type: Array,
        required: true,
    },
    label: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Select options...',
    },
    emptyText: {
        type: String,
        default: 'No options found',
    },
    trackBy: {
        type: String,
        default: null,
    },
    displayBy: {
        type: String,
        default: null,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    required: {
        type: Boolean,
        default: false,
    },
    error: {
        type: String,
        default: '',
    },
    searchable: {
        type: Boolean,
        default: true,
    },
})

const emit = defineEmits(['update:modelValue', 'change'])

const root = ref(null)
const isOpen = ref(false)
const searchQuery = ref('')
const searchInput = ref(null)
const highlightedIndex = ref(0)
const inputId = `multiselect-${Math.random().toString(36).substr(2, 9)}`

const selectedItems = computed(() => {
    if (!props.trackBy) {
        return props.options.filter((opt) => props.modelValue.includes(opt))
    }
    return props.options.filter((opt) => props.modelValue.includes(opt[props.trackBy]))
})

const filteredOptions = computed(() => {
    if (!props.searchable || !searchQuery.value) {
        return props.options
    }

    const query = searchQuery.value.toLowerCase()
    return props.options.filter((option) => {
        const label = getItemLabel(option).toLowerCase()
        return label.includes(query)
    })
})

const getItemValue = (item) => {
    if (!item) return null
    return props.trackBy ? item[props.trackBy] : item
}

const getItemLabel = (item) => {
    if (!item) return ''
    if (props.displayBy) return item[props.displayBy]
    if (typeof item === 'object') return item.name || item.label || item.title || ''
    return String(item)
}

const isSelected = (option) => {
    const value = getItemValue(option)
    return props.modelValue.includes(value)
}

const toggleOption = (option) => {
    if (props.disabled) return

    const value = getItemValue(option)
    let newValue

    if (isSelected(option)) {
        newValue = props.modelValue.filter((v) => v !== value)
    } else {
        newValue = [...props.modelValue, value]
    }

    emit('update:modelValue', newValue)
    emit('change', newValue)
    searchQuery.value = ''
    searchInput.value?.focus()
}

const removeItem = (item) => {
    if (props.disabled) return
    toggleOption(item)
}

const openDropdown = () => {
    if (props.disabled) return
    isOpen.value = true
    highlightedIndex.value = 0
}

const closeDropdown = () => {
    isOpen.value = false
    searchQuery.value = ''
}

const navigateDown = () => {
    if (highlightedIndex.value < filteredOptions.value.length - 1) {
        highlightedIndex.value++
    }
}

const navigateUp = () => {
    if (highlightedIndex.value > 0) {
        highlightedIndex.value--
    }
}

const selectHighlighted = () => {
    if (filteredOptions.value[highlightedIndex.value]) {
        toggleOption(filteredOptions.value[highlightedIndex.value])
    }
}

const handleBackspace = (e) => {
    if (searchQuery.value === '' && selectedItems.value.length > 0) {
        removeItem(selectedItems.value[selectedItems.value.length - 1])
    }
}

const handleClickOutside = (e) => {
    if (!root.value?.contains(e.target)) {
        closeDropdown()
    }
}

watch(
    () => filteredOptions.value,
    () => {
        highlightedIndex.value = 0
    }
)

onMounted(() => {
    document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside)
})
</script>
