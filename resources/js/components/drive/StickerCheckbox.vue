<script setup lang="ts">
import { Check, Minus } from 'lucide-vue-next';

defineProps<{
    checked: boolean;
    indeterminate?: boolean;
    label: string;
}>();

const emit = defineEmits<{
    toggle: [extendRange: boolean];
}>();
</script>

<template>
    <span
        class="relative inline-flex size-11 shrink-0 items-center justify-center"
    >
        <input
            type="checkbox"
            :checked="checked"
            :aria-label="label"
            :aria-checked="indeterminate ? 'mixed' : checked"
            class="size-7 cursor-pointer appearance-none rounded-lg border-[2.5px] border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cobalt"
            :class="checked || indeterminate ? 'bg-lemon' : 'bg-card'"
            @click.prevent="emit('toggle', $event.shiftKey)"
        />
        <Check
            v-if="checked"
            class="pointer-events-none absolute size-4.5 stroke-[3.5] text-[#121212]"
            aria-hidden="true"
        />
        <Minus
            v-else-if="indeterminate"
            class="pointer-events-none absolute size-4 stroke-[3.5] text-[#121212]"
            aria-hidden="true"
        />
    </span>
</template>
