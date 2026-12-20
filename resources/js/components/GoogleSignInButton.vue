<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { redirect } from '@/routes/auth/google';

defineProps<{
    label: string;
}>();

const page = usePage();
const isAvailable = computed(() => page.props.canSignInWithGoogle);
const error = computed(() => page.props.errors.google);
</script>

<template>
    <div v-if="isAvailable" class="flex flex-col gap-4">
        <!-- A full page load: Google's consent screen lives outside the app. -->
        <a
            :href="redirect.url()"
            class="inline-flex h-12 w-full items-center justify-center gap-3 rounded-xl border-[2.5px] border-ink bg-card text-[15px] font-bold shadow-[3px_3px_0_var(--sticker-shadow)] transition-transform hover:-translate-x-px hover:-translate-y-px focus-visible:ring-[3px] focus-visible:ring-cobalt/50 focus-visible:outline-none"
        >
            <svg viewBox="0 0 24 24" class="size-5" aria-hidden="true">
                <path
                    fill="#4285F4"
                    d="M23.5 12.27c0-.85-.08-1.66-.22-2.45H12v4.63h6.46a5.52 5.52 0 0 1-2.4 3.62v3h3.88c2.27-2.09 3.56-5.17 3.56-8.8z"
                />
                <path
                    fill="#34A853"
                    d="M12 24c3.24 0 5.96-1.07 7.94-2.91l-3.88-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.95H1.28v3.1A12 12 0 0 0 12 24z"
                />
                <path
                    fill="#FBBC05"
                    d="M5.29 14.29A7.2 7.2 0 0 1 4.91 12c0-.8.14-1.57.38-2.29v-3.1H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.39l4.01-3.1z"
                />
                <path
                    fill="#EA4335"
                    d="M12 4.77c1.76 0 3.34.61 4.59 1.8l3.44-3.44A11.5 11.5 0 0 0 12 0 12 12 0 0 0 1.28 6.61l4.01 3.1C6.23 6.88 8.88 4.77 12 4.77z"
                />
            </svg>
            {{ label }}
        </a>
        <InputError :message="error" />
        <div
            class="flex items-center gap-3 text-xs font-bold text-muted-foreground"
        >
            <span class="h-[2.5px] flex-1 rounded-full bg-ink/15" />
            o con tu correo
            <span class="h-[2.5px] flex-1 rounded-full bg-ink/15" />
        </div>
    </div>
</template>
