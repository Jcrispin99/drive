<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    BASKET_DRAG_TYPE,
    useDownloadBasket,
} from '@/composables/useDownloadBasket';
import { useDriveSelection } from '@/composables/useDriveSelection';
import { useZipDownload } from '@/composables/useZipDownload';
import drive from '@/routes/drive';
import type { DriveItem } from '@/types';
import DownloadBasket from './DownloadBasket.vue';
import FileCard from './FileCard.vue';
import FilePreviewModal from './FilePreviewModal.vue';
import FolderCard from './FolderCard.vue';
import RenameDialog from './RenameDialog.vue';
import SelectionToolbar from './SelectionToolbar.vue';
import ShareModal from './ShareModal.vue';

type FolderRow = {
    id: number;
    name: string;
    starred: boolean;
};
type FileRow = {
    id: number;
    name: string;
    extension: string | null;
    mime_type: string;
    size: number;
    starred: boolean;
};

const props = defineProps<{
    folders: FolderRow[];
    files: FileRow[];
    /** Name of the place being listed, shown in the basket as "de …". */
    location?: string | null;
}>();

const items = computed<DriveItem[]>(() => [
    ...props.folders.map((folder) => ({
        type: 'folder' as const,
        id: folder.id,
        name: folder.name,
        size: null,
        from: props.location ?? null,
    })),
    ...props.files.map((file) => ({
        type: 'file' as const,
        id: file.id,
        name: file.name,
        size: file.size,
        from: props.location ?? null,
    })),
]);

const selection = useDriveSelection(items);
const basket = useDownloadBasket();
const zip = useZipDownload();

const renameTarget = ref<{
    kind: 'folder' | 'file';
    id: number;
    name: string;
} | null>(null);
const previewTarget = ref<{
    id: number;
    name: string;
    mime_type: string;
} | null>(null);
const shareTarget = ref<{
    id: number;
    name: string;
    type: 'file' | 'folder';
} | null>(null);

function itemOf(type: DriveItem['type'], id: number): DriveItem {
    return items.value.find((item) => item.type === type && item.id === id)!;
}

function onFolderRename(folder: { id: number; name: string }) {
    renameTarget.value = { kind: 'folder', id: folder.id, name: folder.name };
}

function onFileRename(file: { id: number; name: string }) {
    renameTarget.value = { kind: 'file', id: file.id, name: file.name };
}

function toggleBasket(item: DriveItem) {
    if (basket.has(item)) {
        basket.remove(item);
    } else {
        basket.add([item]);
    }
}

function onDragStart(event: DragEvent, item: DriveItem) {
    const dragged = selection.isSelected(item)
        ? selection.selectedItems.value
        : [item];

    event.dataTransfer?.setData(BASKET_DRAG_TYPE, JSON.stringify(dragged));

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'copy';
    }
}

function addSelectionToBasket() {
    basket.add(selection.selectedItems.value);
    selection.clear();
}

function downloadSelection() {
    const chosen = selection.selectedItems.value;

    if (chosen.length === 1 && chosen[0].type === 'file') {
        window.location.href = drive.files.download.url({ file: chosen[0].id });

        return;
    }

    const label =
        chosen.length === 1 ? chosen[0].name : `${chosen.length} elementos`;
    zip.download(chosen, label, 'browser');
}

function downloadFolder(folder: FolderRow) {
    zip.download([itemOf('folder', folder.id)], folder.name, 'browser');
}
</script>

<template>
    <div class="flex flex-wrap items-start gap-6">
        <div class="flex min-w-0 flex-[999_1_480px] flex-col gap-5">
            <SelectionToolbar
                v-if="items.length > 0"
                :selected-items="selection.selectedItems.value"
                :total="items.length"
                :all-selected="selection.allSelected.value"
                :some-selected="selection.someSelected.value"
                @toggle-all="selection.toggleAll"
                @add-to-basket="addSelectionToBasket"
                @download="downloadSelection"
            />

            <div
                v-else
                class="rounded-2xl border-[2.5px] border-dashed border-ink bg-card p-12 text-center"
            >
                <p class="text-sm text-muted-foreground">
                    Esta carpeta está vacía. Sube archivos para empezar.
                </p>
            </div>

            <section v-if="folders.length > 0" class="flex flex-col gap-3">
                <h2 class="font-display text-xl font-extrabold tracking-tight">
                    Carpetas
                </h2>
                <div
                    class="grid grid-cols-[repeat(auto-fill,minmax(190px,1fr))] gap-4"
                >
                    <FolderCard
                        v-for="folder in folders"
                        :key="folder.id"
                        :folder="folder"
                        :selected="
                            selection.isSelected(itemOf('folder', folder.id))
                        "
                        :in-basket="basket.has(itemOf('folder', folder.id))"
                        @select="
                            (extendRange) =>
                                selection.toggle(
                                    itemOf('folder', folder.id),
                                    extendRange,
                                )
                        "
                        @download="downloadFolder(folder)"
                        @toggle-basket="
                            toggleBasket(itemOf('folder', folder.id))
                        "
                        @dragstart="
                            (event) =>
                                onDragStart(event, itemOf('folder', folder.id))
                        "
                        @rename="onFolderRename"
                        @share="(f) => (shareTarget = f)"
                    />
                </div>
            </section>

            <section v-if="files.length > 0" class="flex flex-col gap-3">
                <h2 class="font-display text-xl font-extrabold tracking-tight">
                    Archivos
                </h2>
                <div class="flex flex-col gap-2.5">
                    <FileCard
                        v-for="file in files"
                        :key="file.id"
                        :file="file"
                        :selected="
                            selection.isSelected(itemOf('file', file.id))
                        "
                        :in-basket="basket.has(itemOf('file', file.id))"
                        @select="
                            (extendRange) =>
                                selection.toggle(
                                    itemOf('file', file.id),
                                    extendRange,
                                )
                        "
                        @toggle-basket="toggleBasket(itemOf('file', file.id))"
                        @dragstart="
                            (event) =>
                                onDragStart(event, itemOf('file', file.id))
                        "
                        @rename="onFileRename"
                        @preview="(f) => (previewTarget = f)"
                        @share="(f) => (shareTarget = f)"
                    />
                </div>
            </section>
        </div>

        <DownloadBasket class="flex-[1_1_300px]" />

        <RenameDialog
            v-if="renameTarget"
            :item="renameTarget"
            @close="renameTarget = null"
        />
        <FilePreviewModal
            v-if="previewTarget"
            :file="previewTarget"
            @close="previewTarget = null"
        />
        <ShareModal
            v-if="shareTarget"
            :item="shareTarget"
            @close="shareTarget = null"
        />
    </div>
</template>
