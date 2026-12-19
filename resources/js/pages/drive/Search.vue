<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DriveEmptyState from '@/components/drive/DriveEmptyState.vue';
import DrivePageHeader from '@/components/drive/DrivePageHeader.vue';
import FileBrowser from '@/components/drive/FileBrowser.vue';
import drive from '@/routes/drive';

defineProps<{
    q: string;
    folders: Array<{ id: number; name: string; starred: boolean }>;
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
        breadcrumbs: [{ title: 'Búsqueda', href: drive.search.index().url }],
    },
});
</script>

<template>
    <Head title="Búsqueda" />

    <div class="flex flex-col gap-6 p-4">
        <DrivePageHeader
            :title="q === '' ? 'Buscar' : `Resultados para “${q}”`"
        />

        <FileBrowser v-if="q !== ''" :folders="folders" :files="files" />
        <DriveEmptyState
            v-else
            title="¿Qué buscas?"
            description="Escribe en el buscador de arriba."
        />
    </div>
</template>
