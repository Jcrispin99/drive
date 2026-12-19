<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex flex-col gap-1.5 rounded-2xl border-[2.5px] border-dashed border-ink bg-card px-5 py-8 text-center"
    >
        <p class="font-display text-xl font-extrabold">{{ title }}</p>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </div>
</template>
