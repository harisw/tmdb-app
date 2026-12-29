<script setup>
defineEmits(['pick'])

const EXAMPLES = [
    'a Korean revenge thriller',
    'a time loop story that is funny',
    'a courtroom drama based on a true story',
]
</script>

<template>
    <ul aria-label="Example searches" class="flex flex-wrap gap-2">
        <li v-for="example in EXAMPLES" :key="example">
            <button
                type="button"
                class="min-h-11 cursor-pointer rounded-full border border-white/15 px-4 py-2 text-left text-sm text-white/75 transition-colors hover:border-white/40 hover:text-white active:bg-white/10 focus-visible:outline-2 focus-visible:outline-glow-red motion-reduce:transition-none"
                @click="$emit('pick', example)"
            >
                {{ example }}
            </button>
        </li>
    </ul>
</template>
