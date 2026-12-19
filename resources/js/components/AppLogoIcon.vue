<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        aria-hidden="true"
        :class="className"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            d="M7 18.5a4.2 4.2 0 0 1-.7-8.35A5.6 5.6 0 0 1 17 8.7a4.6 4.6 0 0 1 .4 9.8z"
        />
    </svg>
</template>
