<script setup lang="ts">
import { Download, ShoppingBasket, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ZipProgress from '@/components/drive/ZipProgress.vue';
import {
    BASKET_DRAG_TYPE,
    parseDroppedItems,
    useDownloadBasket,
} from '@/composables/useDownloadBasket';
import { itemKey } from '@/composables/useDriveSelection';
import { useZipDownload } from '@/composables/useZipDownload';
import { formatBytes } from '@/lib/utils';
import type { DriveItem } from '@/types';

const basket = useDownloadBasket();
const { phase, source, download, dismiss } = useZipDownload();

const over = ref(false);
const count = computed(() => basket.items.value.length);
const busy = computed(
    () => source.value === 'basket' && phase.value !== 'idle',
);

const countLabel = computed(() =>
    count.value === 1 ? '1 elemento' : `${count.value} elementos`,
);

const totalLabel = computed(() => {
    const folders = basket.folderCount.value;
    const bytes = formatBytes(basket.fileBytes.value);

    if (folders === 0) {
        return bytes;
    }

    return `${bytes} + ${folders} ${folders === 1 ? 'carpeta' : 'carpetas'}`;
});

function tagFor(item: DriveItem): string {
    if (item.type === 'folder') {
        return 'DIR';
    }

    const dot = item.name.lastIndexOf('.');

    return dot > 0 ? item.name.slice(dot + 1, dot + 5).toUpperCase() : 'ARCH';
}

function detailFor(item: DriveItem): string {
    const what =
        item.type === 'folder' ? 'Carpeta' : formatBytes(item.size ?? 0);

    return item.from ? `${what} · de ${item.from}` : what;
}

function onDragOver(event: DragEvent): void {
    if (event.dataTransfer?.types.includes(BASKET_DRAG_TYPE)) {
        event.preventDefault();
        over.value = true;
    }
}

function onDrop(event: DragEvent): void {
    over.value = false;
    basket.add(
        parseDroppedItems(event.dataTransfer?.getData(BASKET_DRAG_TYPE) ?? ''),
    );
}

function downloadAll(): void {
    download(basket.items.value, 'tu canasta', 'basket');
}

function emptyAfterDownload(): void {
    basket.clear();
    dismiss();
}
</script>

<template>
    <aside
        aria-label="Canasta de descarga"
        class="flex flex-col gap-3.5 self-start rounded-3xl sticker bg-card p-4"
        :class="{ 'shadow-[8px_8px_0_var(--cobalt)]': over }"
        @dragover="onDragOver"
        @dragleave="over = false"
        @drop.prevent="onDrop"
    >
        <div class="flex items-center gap-3">
            <span
                class="flex size-12 shrink-0 items-center justify-center rounded-full border-[2.5px] border-ink bg-lemon"
            >
                <ShoppingBasket
                    class="size-6 text-[#121212]"
                    aria-hidden="true"
                />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="font-display text-2xl font-extrabold tracking-tight">
                    Tu canasta
                </h2>
                <p class="text-sm text-muted-foreground">
                    Junta cosas de varias carpetas y bájalas de una vez.
                </p>
            </div>
            <span
                class="flex h-8 min-w-8 items-center justify-center rounded-full border-[2.5px] border-ink bg-cobalt px-2 text-sm font-bold text-cobalt-foreground"
                :aria-label="countLabel"
                >{{ count }}</span
            >
        </div>

        <div
            v-if="count === 0"
            class="flex flex-col gap-1.5 rounded-2xl border-[2.5px] border-dashed border-ink px-4 py-6 text-center"
            :class="over ? 'bg-lemon-soft' : 'bg-card'"
        >
            <span class="font-display text-lg font-extrabold"
                >Está vacía (por ahora)</span
            >
            <span class="text-sm text-muted-foreground">
                Marca cosas y pulsa “A la canasta”, o arrástralas aquí. Se queda
                guardada mientras navegas por otras carpetas.
            </span>
        </div>

        <template v-else>
            <ul
                class="flex flex-col gap-1 rounded-2xl border-[2.5px] border-dashed p-1.5"
                :class="
                    over ? 'border-cobalt bg-lemon-soft' : 'border-transparent'
                "
            >
                <li
                    v-for="item in basket.items.value"
                    :key="itemKey(item)"
                    class="flex items-center gap-2.5 rounded-xl bg-muted py-1.5 pr-1 pl-2.5"
                >
                    <span
                        class="flex h-7 w-10 shrink-0 items-center justify-center rounded-md border-2 border-ink bg-card text-[11px] font-bold"
                        >{{ tagFor(item) }}</span
                    >
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate text-sm font-bold">{{
                            item.name
                        }}</span>
                        <span class="text-xs text-muted-foreground">{{
                            detailFor(item)
                        }}</span>
                    </span>
                    <button
                        v-if="!busy"
                        type="button"
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl hover:bg-accent"
                        :aria-label="`Quitar ${item.name} de la canasta`"
                        @click="basket.remove(item)"
                    >
                        <X class="size-[18px] stroke-[2.75]" />
                    </button>
                </li>
            </ul>

            <div
                class="flex items-baseline justify-between gap-3 border-t-[2.5px] border-ink pt-3"
            >
                <span class="font-bold">{{ countLabel }}</span>
                <span class="text-right font-display text-xl font-extrabold">{{
                    totalLabel
                }}</span>
            </div>

            <ZipProgress v-if="busy" source="basket">
                <template #done-actions="{ dismiss: keep }">
                    <button
                        type="button"
                        class="h-11 rounded-full sticker-flat bg-card px-4 text-sm font-bold text-foreground"
                        @click="emptyAfterDownload"
                    >
                        Vaciar canasta
                    </button>
                    <button
                        type="button"
                        class="h-11 px-2.5 text-sm font-bold underline"
                        @click="keep"
                    >
                        Mantenerla
                    </button>
                </template>
            </ZipProgress>
            <button
                v-else
                type="button"
                class="flex min-h-14 items-center justify-center gap-2.5 rounded-2xl sticker bg-lemon font-display text-xl font-extrabold text-[#121212] transition-transform motion-safe:hover:-translate-x-0.5 motion-safe:hover:-translate-y-0.5"
                @click="downloadAll"
            >
                <Download
                    class="size-[22px] stroke-[2.75]"
                    aria-hidden="true"
                />
                Descargar todo
            </button>
        </template>
    </aside>
</template>
