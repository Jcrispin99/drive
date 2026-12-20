<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import StorageMeter from '@/components/StorageMeter.vue';
import { show } from '@/routes/plan';

const page = usePage();
const account = computed(() => page.props.account);

const detail = computed(() => {
    const summary = account.value;

    if (!summary || !summary.active) {
        return 'Mira cómo activar Básico';
    }

    if (summary.daysLeft === null) {
        return 'Sin fecha de vencimiento';
    }

    if (summary.code === 'trial') {
        return summary.daysLeft === 1
            ? 'Te queda 1 día'
            : `Te quedan ${summary.daysLeft} días`;
    }

    return `Hasta el ${new Date(summary.endsAt!).toLocaleDateString('es-PE', { day: 'numeric', month: 'short' })}`;
});
</script>

<template>
    <Link
        v-if="account"
        :href="show()"
        class="flex flex-col gap-0.5 rounded-2xl border-[2.5px] border-ink px-3.5 py-2.5 text-[#121212] transition-transform hover:-translate-y-0.5 focus-visible:ring-[3px] focus-visible:ring-cobalt/50 focus-visible:outline-none"
        :class="account.active ? 'bg-lemon' : 'bg-[#ff9f5a]'"
    >
        <span class="font-display text-base leading-tight font-extrabold">
            {{
                account.active
                    ? account.plan
                    : account.plan
                      ? 'Tu plan terminó'
                      : 'Cuenta pendiente'
            }}
        </span>
        <span class="text-xs font-bold">{{ detail }}</span>
        <StorageMeter
            v-if="account.active && account.storageQuota > 0"
            class="mt-2"
            :used="account.storageUsed"
            :quota="account.storageQuota"
        />
    </Link>
</template>
