<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import DriveSearchField from '@/components/drive/DriveSearchField.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header class="flex flex-wrap items-center gap-3 px-4 pt-5 md:px-6">
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="size-10 rounded-xl hover:bg-ink/10" />
            <!-- A single crumb repeats the page title, so only nested pages show the trail. -->
            <Breadcrumbs
                v-if="breadcrumbs.length > 1"
                :breadcrumbs="breadcrumbs"
            />
        </div>
        <DriveSearchField class="ml-auto w-full sm:w-[420px] sm:max-w-full" />
    </header>
</template>
