<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DriveEmptyState from '@/components/drive/DriveEmptyState.vue';
import DrivePageHeader from '@/components/drive/DrivePageHeader.vue';
import FileBrowser from '@/components/drive/FileBrowser.vue';
import drive from '@/routes/drive';

defineProps<{
    files: Array<{
        id: number;
        name: string;
        extension: string | null;
        mime_type: string;
        size: number;
        starred: boolean;
        last_accessed_at: string | null;
    }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Recientes', href: drive.recent.index().url }],
    },
});
</script>

<template>
    <Head title="Recientes" />

    <div class="flex flex-col gap-6 p-4">
        <DrivePageHeader title="Recientes" />
        <DriveEmptyState
            v-if="files.length === 0"
            title="Nada reciente (por ahora)"
            description="Todavía no tienes archivos en tu Drive."
        />
        <FileBrowser v-else :folders="[]" :files="files" />
    </div>
</template>
