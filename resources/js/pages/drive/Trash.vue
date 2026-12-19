<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    File as FileIcon,
    Folder as FolderIcon,
    RotateCcw,
    Trash2,
} from 'lucide-vue-next';
import DriveEmptyState from '@/components/drive/DriveEmptyState.vue';
import DrivePageHeader from '@/components/drive/DrivePageHeader.vue';
import { Button } from '@/components/ui/button';
import drive from '@/routes/drive';

const props = defineProps<{
    folders: Array<{
        id: number;
        name: string;
        path: string;
        deleted_at: string | null;
    }>;
    files: Array<{
        id: number;
        name: string;
        extension: string | null;
        mime_type: string;
        size: number;
        deleted_at: string | null;
    }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Papelera', href: drive.trash.index().url }],
    },
});

function restore(type: 'folder' | 'file', id: number) {
    router.post(
        drive.trash.restore.url({ type, id }),
        {},
        { preserveScroll: true },
    );
}

function purge(type: 'folder' | 'file', id: number, name: string) {
    if (!confirm(`Eliminar "${name}" permanentemente?`)) {
        return;
    }

    router.delete(drive.trash.purge.url({ type, id }), {
        preserveScroll: true,
    });
}

function emptyTrash() {
    if (!confirm('Vaciar la papelera permanentemente?')) {
        return;
    }

    router.delete(drive.trash.empty.url(), { preserveScroll: true });
}

const isEmpty = props.folders.length === 0 && props.files.length === 0;
</script>

<template>
    <Head title="Papelera" />

    <div class="flex flex-col gap-6 p-4">
        <DrivePageHeader title="Papelera">
            <template #actions>
                <Button
                    variant="destructive"
                    :disabled="isEmpty"
                    @click="emptyTrash"
                >
                    <Trash2 class="size-4" /> Vaciar papelera
                </Button>
            </template>
        </DrivePageHeader>

        <DriveEmptyState
            v-if="isEmpty"
            title="Nada por aquí"
            description="La papelera está vacía."
        />

        <ul v-else class="flex flex-col gap-2.5">
            <li
                v-for="folder in folders"
                :key="`f-${folder.id}`"
                class="flex items-center gap-3 rounded-2xl sticker bg-card p-3"
            >
                <FolderIcon class="size-5 text-cobalt" />
                <span class="flex-1 truncate text-[15px] font-bold">{{
                    folder.name
                }}</span>
                <Button
                    variant="outline"
                    size="sm"
                    @click="restore('folder', folder.id)"
                >
                    <RotateCcw class="size-4" /> Restaurar
                </Button>
                <Button
                    variant="destructive"
                    size="sm"
                    @click="purge('folder', folder.id, folder.name)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </li>
            <li
                v-for="file in files"
                :key="`d-${file.id}`"
                class="flex items-center gap-3 rounded-2xl sticker bg-card p-3"
            >
                <FileIcon class="size-5 text-muted-foreground" />
                <span class="flex-1 truncate text-[15px] font-bold">{{
                    file.name
                }}</span>
                <Button
                    variant="outline"
                    size="sm"
                    @click="restore('file', file.id)"
                >
                    <RotateCcw class="size-4" /> Restaurar
                </Button>
                <Button
                    variant="destructive"
                    size="sm"
                    @click="purge('file', file.id, file.name)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </li>
        </ul>
    </div>
</template>
