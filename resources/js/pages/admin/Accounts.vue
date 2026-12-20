<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ChangeValidityDialog from '@/components/admin/ChangeValidityDialog.vue';
import RecordPaymentDialog from '@/components/admin/RecordPaymentDialog.vue';
import DrivePageHeader from '@/components/drive/DrivePageHeader.vue';
import { Button } from '@/components/ui/button';
import { formatBytes } from '@/lib/utils';
import { index, suspend } from '@/routes/admin/accounts';

type Account = {
    id: number;
    name: string;
    email: string;
    createdAt: string;
    code: string | null;
    plan: string | null;
    endsAt: string | null;
    daysLeft: number | null;
    active: boolean;
    storageUsed: number;
    storageQuota: number;
    renewsUntil: string;
    lastPaymentAt: string | null;
};

const props = defineProps<{
    accounts: Account[];
    payments: Array<{
        id: number;
        customer: string;
        amount: number;
        method: string;
        reference: string | null;
        endsAt: string;
        recordedBy: string | null;
        createdAt: string;
    }>;
    timeZone: string;
    monthlyPrice: number;
    paymentMethods: Array<{ value: string; label: string }>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Cuentas', href: index().url }],
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth.user.id);
const paying = ref<Account | null>(null);
const changingValidity = ref<Account | null>(null);

const totals = computed(() => ({
    basic: props.accounts.filter((a) => a.active && a.code === 'basic').length,
    trial: props.accounts.filter((a) => a.active && a.code === 'trial').length,
    ended: props.accounts.filter((a) => !a.active).length,
}));

const shortDate = (iso: string) =>
    new Date(iso).toLocaleDateString('es-PE', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: props.timeZone,
    });

// en-CA writes dates as YYYY-MM-DD, the format date inputs use.
const inputDate = (date: Date) =>
    date.toLocaleDateString('en-CA', { timeZone: props.timeZone });

function planNote(account: Account): string {
    if (!account.plan) {
        return 'Sin plan';
    }

    if (account.endsAt === null) {
        return 'Sin vencimiento';
    }

    return account.active
        ? `Hasta el ${shortDate(account.endsAt)}`
        : `Terminó el ${shortDate(account.endsAt)}`;
}

function suspendAccount(account: Account) {
    if (
        !window.confirm(
            `¿Suspender a ${account.name}? No podrá entrar a su drive hasta que registres un pago o cambies su vigencia.`,
        )
    ) {
        return;
    }

    router.post(
        suspend.url({ user: account.id }),
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Cuentas" />

    <div class="flex flex-col gap-6 p-4">
        <DrivePageHeader
            title="Cuentas"
            :badge="`${accounts.length} en total`"
        />

        <div class="grid gap-3 sm:grid-cols-3">
            <div
                class="rounded-2xl sticker bg-cobalt p-4 text-cobalt-foreground"
            >
                <p class="font-display text-3xl font-extrabold">
                    {{ totals.basic }}
                </p>
                <p class="text-sm font-bold">Pagan Básico</p>
            </div>
            <div class="rounded-2xl sticker bg-lemon p-4 text-ink">
                <p class="font-display text-3xl font-extrabold">
                    {{ totals.trial }}
                </p>
                <p class="text-sm font-bold">En prueba gratis</p>
            </div>
            <div class="rounded-2xl sticker bg-[#ff9f5a] p-4 text-ink">
                <p class="font-display text-3xl font-extrabold">
                    {{ totals.ended }}
                </p>
                <p class="text-sm font-bold">Sin plan activo</p>
            </div>
        </div>

        <section
            class="overflow-hidden rounded-2xl border-[2.5px] border-ink bg-card"
        >
            <div
                v-for="account in accounts"
                :key="account.id"
                class="grid gap-x-6 gap-y-3 border-b-2 border-ink/10 px-4 py-3.5 last:border-b-0 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_10rem_7rem_7rem_15rem] lg:items-center"
            >
                <div class="flex min-w-0 flex-col">
                    <span class="font-bold">{{ account.name }}</span>
                    <span class="text-sm break-all text-muted-foreground">{{
                        account.email
                    }}</span>
                </div>

                <div class="flex flex-col gap-1">
                    <span
                        class="w-fit rounded-full border-2 border-ink px-2.5 py-0.5 text-xs font-bold"
                        :class="
                            !account.active
                                ? 'bg-[#ff9f5a] text-ink'
                                : account.code === 'basic'
                                  ? 'bg-cobalt text-cobalt-foreground'
                                  : 'bg-lemon text-ink'
                        "
                        >{{ account.plan ?? 'Pendiente' }}</span
                    >
                    <span class="text-xs font-semibold text-muted-foreground">{{
                        planNote(account)
                    }}</span>
                    <button
                        v-if="account.plan"
                        type="button"
                        class="w-fit cursor-pointer rounded-sm text-xs font-bold text-cobalt underline underline-offset-2 outline-none hover:no-underline focus-visible:ring-[3px] focus-visible:ring-cobalt/50"
                        @click="changingValidity = account"
                    >
                        Cambiar vigencia
                    </button>
                </div>

                <div class="flex flex-col text-sm">
                    <span class="font-semibold">{{
                        formatBytes(account.storageUsed)
                    }}</span>
                    <span class="text-xs text-muted-foreground"
                        >de {{ account.storageQuota / 1024 ** 3 }} GB</span
                    >
                </div>

                <div class="flex flex-col text-sm">
                    <span class="font-semibold">{{
                        account.lastPaymentAt
                            ? shortDate(account.lastPaymentAt)
                            : 'Nunca'
                    }}</span>
                    <span class="text-xs text-muted-foreground"
                        >último pago</span
                    >
                </div>

                <div class="flex items-center gap-2 lg:justify-end">
                    <Button size="sm" @click="paying = account"
                        >Registrar pago</Button
                    >
                    <Button
                        v-if="account.active && account.id !== currentUserId"
                        size="sm"
                        variant="outline"
                        @click="suspendAccount(account)"
                        >Suspender</Button
                    >
                </div>
            </div>
        </section>

        <section class="flex flex-col gap-3">
            <h2 class="font-display text-2xl font-extrabold">
                Pagos recientes
            </h2>
            <p
                v-if="payments.length === 0"
                class="rounded-2xl border-[2.5px] border-dashed border-ink px-5 py-6 text-center text-sm font-semibold"
            >
                Todavía no registras pagos.
            </p>
            <div
                v-else
                class="overflow-hidden rounded-2xl border-[2.5px] border-ink bg-card"
            >
                <div
                    v-for="payment in payments"
                    :key="payment.id"
                    class="flex flex-wrap items-center gap-x-6 gap-y-1 border-b-2 border-ink/10 px-4 py-3 text-sm last:border-b-0"
                >
                    <span class="w-28 font-semibold">{{
                        shortDate(payment.createdAt)
                    }}</span>
                    <span class="min-w-[200px] flex-1 break-all">{{
                        payment.customer
                    }}</span>
                    <span class="w-24 font-display text-lg font-extrabold"
                        >S/ {{ payment.amount }}</span
                    >
                    <span class="w-56"
                        >{{ payment.method }} · hasta el
                        {{ shortDate(payment.endsAt) }}</span
                    >
                    <span class="w-40 text-muted-foreground">{{
                        payment.reference ?? '—'
                    }}</span>
                    <span class="text-xs text-muted-foreground"
                        >por {{ payment.recordedBy ?? '—' }}</span
                    >
                </div>
            </div>
        </section>

        <RecordPaymentDialog
            v-if="paying"
            :account="paying"
            :today="inputDate(new Date())"
            :monthly-price="monthlyPrice"
            :payment-methods="paymentMethods"
            @close="paying = null"
        />
        <ChangeValidityDialog
            v-if="changingValidity"
            :account="changingValidity"
            :last-day="
                changingValidity.endsAt &&
                inputDate(new Date(changingValidity.endsAt))
            "
            :today="inputDate(new Date())"
            @close="changingValidity = null"
        />
    </div>
</template>
