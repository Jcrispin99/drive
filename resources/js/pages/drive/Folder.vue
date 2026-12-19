<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import DrivePageHeader from '@/components/drive/DrivePageHeader.vue';
import FileBrowser from '@/components/drive/FileBrowser.vue';
import NewFolderDialog from '@/components/drive/NewFolderDialog.vue';
import UploadDropzone from '@/components/drive/UploadDropzone.vue';
import drive from '@/routes/drive';

defineProps<{
    folder: {
        id: number;
        name: string;
        path: string;
        parent_id: number | null;
        starred: boolean;
    };
    breadcrumbs: Array<{ id: number; name: string }>;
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
    <Head :title="folder.name" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <DrivePageHeader :title="folder.name">
            <template #above>
                <nav
                    aria-label="Ruta de la carpeta"
                    class="flex flex-wrap items-center gap-1 text-sm font-bold text-muted-foreground"
                >
                    <Link
                        :href="drive.index().url"
                        class="hover:text-foreground"
                        >Mi Drive</Link
                    >
                    <template
                        v-for="(crumb, idx) in breadcrumbs"
                        :key="crumb.id"
                    >
                        <ChevronRight class="size-4" />
                        <Link
                            v-if="idx < breadcrumbs.length - 1"
                            :href="drive.folders.show.url({ folder: crumb.id })"
                            class="hover:text-foreground"
                            >{{ crumb.name }}</Link
                        >
                        <span v-else class="font-medium text-foreground">{{
                            crumb.name
                        }}</span>
                    </template>
                </nav>
            </template>
            <template #actions>
                <NewFolderDialog :parent-id="folder.id" />
            </template>
        </DrivePageHeader>

        <UploadDropzone :folder-id="folder.id" />

        <FileBrowser
            :folders="folders"
            :files="files"
            :location="folder.name"
        />
    </div>
</template>
