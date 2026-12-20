<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Check, Mail, MessageCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import DrivePageHeader from '@/components/drive/DrivePageHeader.vue';
import StorageMeter from '@/components/StorageMeter.vue';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/plan';

const props = defineProps<{
    trial: { days: number; retentionDays: number; storageQuota: number };
    basic: {
        monthlyPrice: number;
        retentionDays: number;
        storageQuota: number;
        maxFileMb: number;
    };
    contact: { email: string | null; whatsapp: string | null };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Tu plan', href: show().url }],
    },
});

const page = usePage();
const account = computed(() => page.props.account);
const email = computed(() => page.props.auth.user.email);

const gigabytes = (bytes: number) => `${bytes / 1024 ** 3} GB`;
const maxFile = computed(() =>
    props.basic.maxFileMb >= 1024
        ? `${props.basic.maxFileMb / 1024} GB`
        : `${props.basic.maxFileMb} MB`,
);
const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString('es-PE', {
        day: 'numeric',
        month: 'long',
    });

const status = computed(() => {
    const summary = account.value;

    if (!summary?.plan) {
        return {
            title: 'Tu cuenta todavía no tiene plan',
            detail: 'Activa Básico para empezar a guardar tus archivos.',
        };
    }

    if (!summary.active) {
        return {
            title: `Tu ${summary.plan.toLowerCase()} terminó`,
            detail: `Terminó el ${formatDate(summary.endsAt!)}. Activa Básico para volver a entrar a tu drive.`,
        };
    }

    if (summary.endsAt === null) {
        return {
            title: `Estás en ${summary.plan}`,
            detail: 'Tu plan no tiene fecha de vencimiento.',
        };
    }

    return {
        title: `Estás en ${summary.plan}`,
        detail:
            summary.daysLeft === 1
                ? `Te queda 1 día, hasta el ${formatDate(summary.endsAt)}.`
                : `Te quedan ${summary.daysLeft} días, hasta el ${formatDate(summary.endsAt)}.`,
    };
});

const whatsappUrl = computed(() =>
    props.contact.whatsapp
        ? `https://wa.me/${props.contact.whatsapp}?text=${encodeURIComponent('Hola, quiero activar el plan Básico de drive.')}`
        : null,
);
const mailUrl = computed(() =>
    props.contact.email
        ? `mailto:${props.contact.email}?subject=${encodeURIComponent('Activar plan Básico')}`
        : null,
);
</script>

<template>
    <Head title="Tu plan" />

    <div class="flex max-w-4xl flex-col gap-6 p-4">
        <DrivePageHeader title="Tu plan" />

        <section
            class="flex flex-col gap-4 rounded-3xl sticker p-5"
            :class="account?.active ? 'bg-lemon' : 'bg-[#ff9f5a]'"
        >
            <div class="flex flex-col gap-1">
                <p class="font-display text-2xl font-extrabold">
                    {{ status.title }}
                </p>
                <p class="text-sm font-semibold">{{ status.detail }}</p>
            </div>
            <StorageMeter
                v-if="account && account.storageQuota > 0"
                class="max-w-sm"
                :used="account.storageUsed"
                :quota="account.storageQuota"
            />
        </section>

        <div class="grid gap-5 md:grid-cols-2">
            <article
                class="flex flex-col gap-3 rounded-3xl border-[2.5px] border-ink bg-card p-5"
            >
                <p class="text-xs font-bold tracking-wide uppercase">
                    Para empezar
                </p>
                <h2 class="font-display text-2xl font-extrabold">
                    Prueba gratis
                </h2>
                <p class="font-display text-4xl font-extrabold">
                    S/ 0
                    <span class="font-sans text-base font-bold"
                        >· {{ trial.days }} días</span
                    >
                </p>
                <ul class="flex flex-col gap-2 text-sm font-semibold">
                    <li class="flex items-center gap-2">
                        <Check class="size-4" />
                        {{ gigabytes(trial.storageQuota) }} de espacio
                    </li>
                    <li class="flex items-center gap-2">
                        <Check class="size-4" />
                        Archivos de hasta {{ maxFile }}
                    </li>
                    <li class="flex items-center gap-2">
                        <Check class="size-4" />
                        Todo se borra a los {{ trial.retentionDays }} días
                    </li>
                </ul>
            </article>

            <article
                class="relative flex flex-col gap-3 rounded-3xl sticker bg-cobalt p-5 text-cobalt-foreground"
            >
                <span
                    class="absolute -top-3 right-5 -rotate-3 rounded-full border-[2.5px] border-ink bg-lemon px-3 py-1 text-xs font-bold text-ink"
                    >Pago mensual</span
                >
                <p class="text-xs font-bold tracking-wide uppercase">
                    Para quedarte
                </p>
                <h2 class="font-display text-2xl font-extrabold">Básico</h2>
                <p class="font-display text-4xl font-extrabold">
                    S/ {{ basic.monthlyPrice }}
                    <span class="font-sans text-base font-bold">al mes</span>
                </p>
                <ul class="flex flex-col gap-2 text-sm font-semibold">
                    <li class="flex items-center gap-2">
                        <Check class="size-4" />
                        {{ gigabytes(basic.storageQuota) }} de espacio
                    </li>
                    <li class="flex items-center gap-2">
                        <Check class="size-4" />
                        Archivos de hasta {{ maxFile }}
                    </li>
                    <li class="flex items-center gap-2">
                        <Check class="size-4" />
                        Tus archivos se guardan {{ basic.retentionDays }} días
                    </li>
                </ul>
            </article>
        </div>

        <section
            class="flex flex-col gap-4 rounded-3xl border-[2.5px] border-ink bg-card p-5"
        >
            <h2 class="font-display text-2xl font-extrabold">
                Cómo activar Básico
            </h2>
            <ol class="flex flex-col gap-3 text-sm font-semibold">
                <li class="flex gap-3">
                    <span
                        class="grid size-7 shrink-0 place-items-center rounded-full border-2 border-ink bg-lemon font-display font-extrabold"
                        >1</span
                    >
                    <span class="pt-1"
                        >Paga S/ {{ basic.monthlyPrice }} por Yape, Plin,
                        transferencia o en efectivo.</span
                    >
                </li>
                <li class="flex gap-3">
                    <span
                        class="grid size-7 shrink-0 place-items-center rounded-full border-2 border-ink bg-lemon font-display font-extrabold"
                        >2</span
                    >
                    <span class="pt-1"
                        >Escríbenos con la constancia y el correo de tu cuenta:
                        <strong class="break-all">{{ email }}</strong></span
                    >
                </li>
                <li class="flex gap-3">
                    <span
                        class="grid size-7 shrink-0 place-items-center rounded-full border-2 border-ink bg-lemon font-display font-extrabold"
                        >3</span
                    >
                    <span class="pt-1"
                        >Activamos tu plan apenas confirmemos el pago.</span
                    >
                </li>
            </ol>
            <div
                v-if="whatsappUrl || mailUrl"
                class="flex flex-wrap items-center gap-3"
            >
                <Button v-if="whatsappUrl" as-child>
                    <a :href="whatsappUrl" target="_blank" rel="noopener">
                        <MessageCircle />
                        Escribir por WhatsApp
                    </a>
                </Button>
                <Button
                    v-if="mailUrl"
                    :variant="whatsappUrl ? 'outline' : 'default'"
                    as-child
                >
                    <a :href="mailUrl">
                        <Mail />
                        {{ contact.email }}
                    </a>
                </Button>
            </div>
        </section>
    </div>
</template>
