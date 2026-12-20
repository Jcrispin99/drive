<script setup lang="ts">
import { computed } from 'vue';
import { formatBytes } from '@/lib/utils';

const props = defineProps<{
    used: number;
    quota: number;
}>();

const percent = computed(() =>
    props.quota > 0 ? Math.min(100, (props.used / props.quota) * 100) : 100,
);

const quotaLabel = computed(() => `${props.quota / 1024 ** 3} GB`);
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <div
            class="h-3 overflow-hidden rounded-full border-2 border-ink bg-paper"
            role="meter"
            :aria-valuenow="Math.round(percent)"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="`Espacio usado: ${formatBytes(used)} de ${quotaLabel}`"
        >
            <div
                class="h-full rounded-full"
                :class="percent >= 90 ? 'bg-[#ff5a36]' : 'bg-ink'"
                :style="{ width: `${percent}%` }"
            />
        </div>
        <span class="text-xs font-bold">
            {{ formatBytes(used) }} de {{ quotaLabel }}
        </span>
    </div>
</template>
