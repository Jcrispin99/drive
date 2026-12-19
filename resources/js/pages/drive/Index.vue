<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DrivePageHeader from '@/components/drive/DrivePageHeader.vue';
import FileBrowser from '@/components/drive/FileBrowser.vue';
import NewFolderDialog from '@/components/drive/NewFolderDialog.vue';
import UploadDropzone from '@/components/drive/UploadDropzone.vue';
import drive from '@/routes/drive';

defineProps<{
    folders: Array<{
        id: number;
        name: string;
        starred: boolean;
    }>;
    files: Array<{
        id: number;
        name: string;
        extension: string | null;
        mime_type: string;
        size: number;
        starred: boolean;
    }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Mi Drive', href: drive.index().url }],
    },
});
</script>

<template>
    <Head title="Mi Drive" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <DrivePageHeader
            title="Mi Drive"
            badge="Marca uno por uno o todo de una vez"
        >
            <template #actions>
                <NewFolderDialog :parent-id="null" />
            </template>
        </DrivePageHeader>

        <UploadDropzone :folder-id="null" />

        <FileBrowser :folders="folders" :files="files" location="Mi Drive" />
    </div>
</template>
