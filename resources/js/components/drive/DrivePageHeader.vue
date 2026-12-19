<script setup lang="ts">
defineProps<{
    title: string;
    badge?: string;
}>();
</script>

<template>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex min-w-0 flex-col gap-1.5">
            <slot name="above" />
            <div class="flex min-w-0 flex-wrap items-center gap-3.5">
                <h1
                    class="truncate font-display text-[44px] leading-none font-extrabold tracking-[-0.03em]"
                >
                    {{ title }}
                </h1>
                <span
                    v-if="badge"
                    class="-rotate-3 rounded-full border-[2.5px] border-ink bg-cobalt px-3.5 py-1.5 text-sm font-bold text-cobalt-foreground"
                    >{{ badge }}</span
                >
            </div>
        </div>
        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
