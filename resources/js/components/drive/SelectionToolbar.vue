<script setup lang="ts">
import { Download, ShoppingBasket } from 'lucide-vue-next';
import { computed } from 'vue';
import StickerCheckbox from '@/components/drive/StickerCheckbox.vue';
import ZipProgress from '@/components/drive/ZipProgress.vue';
import { useZipDownload } from '@/composables/useZipDownload';
import { formatBytes } from '@/lib/utils';
import type { DriveItem } from '@/types';

const props = defineProps<{
    selectedItems: DriveItem[];
    total: number;
    allSelected: boolean;
    someSelected: boolean;
}>();

const emit = defineEmits<{
    toggleAll: [];
    addToBasket: [];
    download: [];
}>();

const { phase, source } = useZipDownload();
const busy = computed(
    () => source.value === 'browser' && phase.value !== 'idle',
);

const count = computed(() => props.selectedItems.length);
const summary = computed(() => {
    if (count.value === 0) {
        return 'Seleccionar todo';
    }

    const text = `${count.value} de ${props.total} ${count.value === 1 ? 'seleccionado' : 'seleccionados'}`;
    const hasFolders = props.selectedItems.some(
        (item) => item.type === 'folder',
    );

    if (hasFolders) {
        return text;
    }

    const bytes = props.selectedItems.reduce(
        (sum, item) => sum + (item.size ?? 0),
        0,
    );

    return `${text} · ${formatBytes(bytes)}`;
});

const downloadLabel = computed(() =>
    count.value === 1 && props.selectedItems[0].type === 'file'
        ? 'Descargar'
        : 'Descargar .zip',
);
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <div
            class="flex flex-wrap items-center gap-2.5 rounded-2xl sticker bg-card p-2 pl-1.5"
        >
            <label
                class="flex min-h-11 min-w-0 flex-[1_1_240px] cursor-pointer items-center gap-1.5"
            >
                <StickerCheckbox
                    :checked="allSelected"
                    :indeterminate="someSelected"
                    label="Seleccionar todo"
                    @toggle="emit('toggleAll')"
                />
                <span class="text-[15px] font-bold">{{ summary }}</span>
            </label>

            <ZipProgress v-if="busy" source="browser" />
            <template v-else>
                <button
                    type="button"
                    class="flex h-11 items-center gap-2 rounded-xl sticker-flat bg-card px-3.5 text-sm font-bold hover:bg-accent disabled:cursor-not-allowed disabled:opacity-45"
                    :disabled="count === 0"
                    @click="emit('addToBasket')"
                >
                    <ShoppingBasket class="size-[18px]" aria-hidden="true" />
                    A la canasta
                </button>
                <button
                    type="button"
                    class="flex h-11 items-center gap-2 rounded-xl sticker-flat bg-lemon px-4 text-sm font-bold text-[#121212] hover:bg-lemon-deep disabled:cursor-not-allowed disabled:opacity-45"
                    :disabled="count === 0"
                    @click="emit('download')"
                >
                    <Download
                        class="size-[18px] stroke-[2.75]"
                        aria-hidden="true"
                    />
                    {{ downloadLabel }}
                </button>
            </template>
        </div>
        <p class="pl-1 text-[13px] text-muted-foreground">
            Truco: mantén Shift y haz clic en otra casilla para marcar todo el
            rango.
        </p>
    </div>
</template>
