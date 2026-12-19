<script setup lang="ts">
import { computed } from 'vue';
import { useZipDownload } from '@/composables/useZipDownload';

const props = defineProps<{
    source: string;
}>();

const { phase, label, source: activeSource, dismiss } = useZipDownload();

const active = computed(
    () => activeSource.value === props.source && phase.value !== 'idle',
);
</script>

<template>
    <div
        v-if="active"
        role="status"
        class="flex min-w-0 flex-[1_1_280px] flex-col gap-1.5"
    >
        <template v-if="phase === 'preparing'">
            <span class="text-sm font-bold">Preparando {{ label }}…</span>
            <span
                class="block h-[18px] overflow-hidden rounded-full border-[2.5px] border-ink bg-muted"
            >
                <span
                    class="block h-full w-full stripes motion-safe:animate-stripes"
                />
            </span>
        </template>

        <div
            v-else-if="phase === 'done'"
            class="flex flex-wrap items-center gap-2.5 rounded-xl border-[2.5px] border-ink bg-mint py-1 pr-1 pl-3 text-[#121212]"
        >
            <span class="min-w-0 flex-1 text-sm font-bold"
                >¡Listo! {{ label }} ya está bajando.</span
            >
            <slot name="done-actions" :dismiss="dismiss">
                <button
                    type="button"
                    class="h-11 rounded-[10px] sticker-flat bg-card px-4 text-sm font-bold text-foreground"
                    @click="dismiss"
                >
                    Ok
                </button>
            </slot>
        </div>

        <div
            v-else
            class="flex flex-wrap items-center gap-2.5 rounded-xl border-[2.5px] border-ink bg-destructive/15 py-1 pr-1 pl-3"
        >
            <span class="min-w-0 flex-1 text-sm font-bold">
                No pudimos preparar la descarga. Revisa que todo siga existiendo
                e inténtalo de nuevo.
            </span>
            <button
                type="button"
                class="h-11 rounded-[10px] sticker-flat bg-card px-4 text-sm font-bold"
                @click="dismiss"
            >
                Ok
            </button>
        </div>
    </div>
</template>
