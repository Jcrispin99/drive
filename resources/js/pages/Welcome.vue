<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowUpRight, Download, Link2, ShoppingBasket } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import { login, register } from '@/routes';
import drive from '@/routes/drive';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);

const IKOODEV_URL = 'https://ikoodev.com';

const page = usePage();
const retentionDays = computed(() => page.props.driveRetentionDays);
const isSignedIn = computed(() => page.props.auth.user !== null);

const steps = computed(() => [
    {
        title: 'Subes',
        text: 'Arrastra archivos o carpetas completas.',
    },
    {
        title: 'Compartes o descargas',
        text: 'Con un enlace, o todo junto en un .zip.',
    },
    {
        title: `A los ${retentionDays.value} días se borra`,
        text: 'Solito, sin que tengas que hacer nada.',
    },
]);

const features = [
    {
        icon: Download,
        tint: 'bg-lemon',
        title: 'Carpetas enteras en un .zip',
        text: 'Marca una carpeta, varias o todo y bájalo de una sola vez.',
    },
    {
        icon: ShoppingBasket,
        tint: 'bg-[#8fa3ff]',
        title: 'Tu canasta de descarga',
        text: 'Junta cosas de distintas carpetas y descárgalas juntas.',
    },
    {
        icon: Link2,
        tint: 'bg-[#ff9f5a]',
        title: 'Comparte con un enlace',
        text: 'Da acceso a otras personas sin mandar adjuntos pesados.',
    },
];

const sampleFiles = [
    { tag: 'PPT', tint: 'bg-lemon', name: 'presentacion-final.pptx', days: 6 },
    { tag: 'MP4', tint: 'bg-[#8fa3ff]', name: 'video-demo.mp4', days: 3 },
    { tag: 'PDF', tint: 'bg-[#dadad2]', name: 'contrato-firmado.pdf', days: 1 },
];
</script>

<template>
    <Head title="Comparte archivos sin enredos" />

    <div class="min-h-screen bg-background text-foreground">
        <header
            class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 pt-6"
        >
            <Link :href="drive.index()" class="rounded-xl">
                <AppLogo />
                <span class="sr-only">Ir a Mi Drive</span>
            </Link>

            <nav class="flex items-center gap-2" aria-label="Cuenta">
                <Link
                    v-if="isSignedIn"
                    :href="drive.index()"
                    class="inline-flex h-11 items-center rounded-xl border-[2.5px] border-ink bg-lemon px-4 text-sm font-bold text-[#121212] hover:bg-lemon-deep"
                >
                    Ir a mi Drive
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="inline-flex h-11 items-center rounded-xl border-[2.5px] border-ink bg-card px-4 text-sm font-bold hover:bg-lemon-soft"
                    >
                        Entrar
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="register()"
                        class="inline-flex h-11 items-center rounded-xl border-[2.5px] border-ink bg-lemon px-4 text-sm font-bold text-[#121212] hover:bg-lemon-deep"
                    >
                        Crear cuenta
                    </Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto flex max-w-6xl flex-col gap-20 px-5 pt-14 pb-16">
            <section class="grid items-center gap-12 lg:grid-cols-[1.15fr_1fr]">
                <div class="flex flex-col items-start gap-6">
                    <span
                        class="-rotate-2 rounded-full border-[2.5px] border-ink bg-cobalt px-3.5 py-1.5 text-sm font-bold text-cobalt-foreground"
                    >
                        Para pasar archivos de un lado a otro
                    </span>
                    <h1
                        class="font-display text-5xl leading-[0.95] font-extrabold tracking-[-0.03em] sm:text-7xl"
                    >
                        Sube, comparte y descarga sin enredos.
                    </h1>
                    <p class="max-w-xl text-lg text-muted-foreground">
                        Guarda archivos y carpetas, compártelos con un enlace y
                        bájalos todos juntos en un .zip. Nada se queda para
                        siempre: todo se borra solo a los
                        {{ retentionDays }} días.
                    </p>
                    <div class="flex flex-wrap items-center gap-3">
                        <Link
                            :href="isSignedIn ? drive.index() : login()"
                            class="inline-flex h-14 items-center gap-2 rounded-2xl border-[2.5px] border-ink bg-lemon px-6 font-display text-lg font-extrabold text-[#121212] shadow-[4px_4px_0_var(--sticker-shadow)] transition-transform hover:-translate-x-0.5 hover:-translate-y-0.5"
                        >
                            {{
                                isSignedIn
                                    ? 'Ir a mi Drive'
                                    : 'Entrar a mi Drive'
                            }}
                        </Link>
                        <a
                            :href="IKOODEV_URL"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex h-14 items-center gap-1.5 px-2 font-bold underline decoration-cobalt decoration-2 underline-offset-4 hover:text-cobalt"
                        >
                            Conoce ikoodev
                            <ArrowUpRight class="size-4" aria-hidden="true" />
                        </a>
                    </div>
                </div>

                <!-- Decorative preview of the Drive, with the countdown on each file. -->
                <div class="relative" aria-hidden="true">
                    <div
                        class="flex rotate-2 flex-col gap-3 rounded-3xl border-[2.5px] border-ink bg-card p-5 shadow-[8px_8px_0_var(--sticker-shadow)]"
                    >
                        <div class="flex items-center justify-between pl-14">
                            <span class="font-display text-2xl font-extrabold"
                                >Mi Drive</span
                            >
                            <span
                                class="rounded-full bg-cobalt px-2.5 py-1 text-xs font-bold text-cobalt-foreground"
                                >3 archivos</span
                            >
                        </div>
                        <div
                            v-for="file in sampleFiles"
                            :key="file.name"
                            class="flex items-center gap-3 rounded-2xl border-[2.5px] border-ink bg-card p-2 pr-3"
                        >
                            <span
                                class="flex h-8 w-12 shrink-0 items-center justify-center rounded-lg border-2 border-ink text-xs font-bold text-[#121212]"
                                :class="file.tint"
                                >{{ file.tag }}</span
                            >
                            <span class="min-w-0 flex-1 truncate font-bold">{{
                                file.name
                            }}</span>
                            <span
                                class="shrink-0 rounded-full border-2 border-ink px-2 py-0.5 text-xs font-bold whitespace-nowrap"
                                :class="
                                    file.days === 1
                                        ? 'bg-[#ff9f5a] text-[#121212]'
                                        : 'bg-lemon-soft'
                                "
                                >se borra en {{ file.days }}
                                {{ file.days === 1 ? 'día' : 'días' }}</span
                            >
                        </div>
                    </div>
                    <span
                        class="absolute -top-5 -left-3 flex size-20 -rotate-12 flex-col items-center justify-center rounded-full border-[2.5px] border-ink bg-lemon text-[#121212] shadow-[3px_3px_0_var(--sticker-shadow)]"
                    >
                        <span
                            class="font-display text-3xl leading-none font-extrabold"
                            >{{ retentionDays }}</span
                        >
                        <span class="text-xs font-bold">días</span>
                    </span>
                </div>
            </section>

            <section
                id="siete-dias"
                aria-labelledby="retention-title"
                class="flex flex-col gap-8 rounded-[28px] border-[2.5px] border-ink bg-lemon p-6 text-[#121212] shadow-[6px_6px_0_var(--sticker-shadow)] sm:p-10"
            >
                <div class="flex flex-wrap items-center gap-5">
                    <span
                        class="flex size-24 shrink-0 flex-col items-center justify-center rounded-full border-[2.5px] border-[#121212] bg-white"
                    >
                        <span
                            class="font-display text-5xl leading-none font-extrabold"
                            >{{ retentionDays }}</span
                        >
                        <span class="text-sm font-bold">días</span>
                    </span>
                    <div class="flex max-w-2xl flex-col gap-2">
                        <h2
                            id="retention-title"
                            class="font-display text-3xl leading-tight font-extrabold tracking-tight sm:text-4xl"
                        >
                            Todo se borra solo a los {{ retentionDays }} días
                        </h2>
                        <p class="text-base">
                            Cada archivo y carpeta se elimina automáticamente
                            {{ retentionDays }} días después de subirlo. Así el
                            servicio se mantiene rápido y ligero para todos.
                            Descarga lo que quieras conservar antes de que se
                            cumpla el plazo.
                        </p>
                    </div>
                </div>

                <ol class="grid gap-3 sm:grid-cols-3">
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="flex items-start gap-3 rounded-2xl border-[2.5px] border-[#121212] bg-white p-4"
                    >
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#121212] font-display font-extrabold text-white"
                            >{{ index + 1 }}</span
                        >
                        <span class="flex flex-col gap-0.5">
                            <span class="font-bold">{{ step.title }}</span>
                            <span class="text-sm text-[#55554e]">{{
                                step.text
                            }}</span>
                        </span>
                    </li>
                </ol>
            </section>

            <section
                aria-labelledby="features-title"
                class="flex flex-col gap-6"
            >
                <h2
                    id="features-title"
                    class="font-display text-3xl font-extrabold tracking-tight sm:text-4xl"
                >
                    Lo que puedes hacer
                </h2>
                <div class="grid gap-5 sm:grid-cols-3">
                    <article
                        v-for="feature in features"
                        :key="feature.title"
                        class="flex flex-col gap-3 rounded-3xl sticker bg-card p-5"
                    >
                        <span
                            class="flex size-12 items-center justify-center rounded-full border-[2.5px] border-ink text-[#121212]"
                            :class="feature.tint"
                        >
                            <component
                                :is="feature.icon"
                                class="size-6"
                                aria-hidden="true"
                            />
                        </span>
                        <h3 class="font-display text-xl font-extrabold">
                            {{ feature.title }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ feature.text }}
                        </p>
                    </article>
                </div>
            </section>

            <section
                aria-labelledby="ikoodev-title"
                class="flex flex-col items-start gap-5 rounded-[28px] bg-ink p-6 text-paper sm:p-10"
            >
                <span
                    class="rotate-2 rounded-full bg-lemon px-3.5 py-1.5 text-sm font-bold text-[#121212]"
                >
                    Hecho por ikoodev
                </span>
                <h2
                    id="ikoodev-title"
                    class="max-w-3xl font-display text-3xl leading-tight font-extrabold tracking-tight sm:text-5xl"
                >
                    ¿Necesitas algo hecho a tu medida?
                </h2>
                <p class="max-w-2xl text-lg opacity-80">
                    drive es un proyecto de ikoodev. Desarrollamos software
                    personalizado: sistemas, aplicaciones y páginas web pensadas
                    para lo que tu negocio necesita. Cuéntanos tu idea.
                </p>
                <a
                    :href="IKOODEV_URL"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex h-14 items-center gap-2 rounded-2xl border-[2.5px] border-paper bg-lemon px-6 font-display text-lg font-extrabold text-[#121212] hover:bg-lemon-deep"
                >
                    Visitar ikoodev.com
                    <ArrowUpRight class="size-5" aria-hidden="true" />
                </a>
            </section>
        </main>

        <footer class="mx-auto max-w-6xl px-5">
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t-[2.5px] border-ink py-6 text-sm font-bold"
            >
                <span>
                    drive · un servicio de
                    <a
                        :href="IKOODEV_URL"
                        target="_blank"
                        rel="noopener"
                        class="underline decoration-cobalt decoration-2 underline-offset-4 hover:text-cobalt"
                        >ikoodev</a
                    >
                </span>
                <span class="text-muted-foreground"
                    >Los archivos se borran a los
                    {{ retentionDays }} días.</span
                >
            </div>
        </footer>
    </div>
</template>
