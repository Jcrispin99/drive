<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { File as FileIcon, Folder as FolderIcon } from 'lucide-vue-next';
import DriveEmptyState from '@/components/drive/DriveEmptyState.vue';
import DrivePageHeader from '@/components/drive/DrivePageHeader.vue';
import drive from '@/routes/drive';

defineProps<{
    folders: Array<{
        id: number;
        name: string;
        path: string;
        shared_by: string;
        permission: 'view' | 'edit';
    }>;
    files: Array<{
        id: number;
        name: string;
        mime_type: string;
        size: number;
        shared_by: string;
        permission: 'view' | 'edit';
    }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Compartido conmigo', href: drive.shared.index().url },
        ],
    },
});
</script>

<template>
    <Head title="Compartido conmigo" />

    <div class="flex flex-col gap-6 p-4">
        <DrivePageHeader title="Compartido conmigo" />

        <DriveEmptyState
            v-if="folders.length === 0 && files.length === 0"
            title="Nada compartido aún"
            description="Nadie ha compartido nada contigo aún."
        />

        <ul v-else class="flex flex-col gap-2.5">
            <li
                v-for="folder in folders"
                :key="`f-${folder.id}`"
                class="flex items-center gap-3 rounded-2xl sticker bg-card p-3"
            >
                <FolderIcon class="size-5 text-cobalt" />
                <Link
                    :href="drive.folders.show.url({ folder: folder.id })"
                    class="flex-1 truncate text-[15px] font-bold hover:underline"
                    >{{ folder.name }}</Link
                >
                <span class="text-xs text-muted-foreground"
                    >de {{ folder.shared_by }}</span
                >
                <span
                    class="rounded-full bg-cobalt px-2 py-1 text-xs font-bold text-cobalt-foreground"
                    >{{ folder.permission }}</span
                >
            </li>
            <li
                v-for="file in files"
                :key="`d-${file.id}`"
                class="flex items-center gap-3 rounded-2xl sticker bg-card p-3"
            >
                <FileIcon class="size-5 text-muted-foreground" />
                <a
                    :href="drive.files.preview.url({ file: file.id })"
                    target="_blank"
                    rel="noopener"
                    class="flex-1 truncate text-[15px] font-bold hover:underline"
                    >{{ file.name }}</a
                >
                <span class="text-xs text-muted-foreground"
                    >de {{ file.shared_by }}</span
                >
                <span
                    class="rounded-full bg-cobalt px-2 py-1 text-xs font-bold text-cobalt-foreground"
                    >{{ file.permission }}</span
                >
            </li>
        </ul>
    </div>
</template>
