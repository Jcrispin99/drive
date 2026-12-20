<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/admin/accounts/payments';

const props = defineProps<{
    account: { id: number; name: string; email: string };
    monthlyPrice: number;
    paymentMethods: Array<{ value: string; label: string }>;
}>();

const emit = defineEmits<{ close: [] }>();

const open = ref(true);
const form = useForm({
    months: 1,
    amount: props.monthlyPrice,
    method: 'yape',
    reference: '',
});

const amountTouched = ref(false);

watch(
    () => form.months,
    (months) => {
        if (!amountTouched.value) {
            form.amount = Number(months) * props.monthlyPrice;
        }
    },
);

watch(open, (isOpen) => {
    if (!isOpen) {
        emit('close');
    }
});

const monthOptions = computed(() =>
    Array.from({ length: 12 }, (_, index) => index + 1),
);

function submit() {
    form.post(store.url({ user: props.account.id }), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Registrar pago</DialogTitle>
                <DialogDescription>
                    {{ account.name }} · {{ account.email }}. Al guardar tendrá
                    Básico por los meses pagados, que se suman a los que le
                    queden de ese plan.
                </DialogDescription>
            </DialogHeader>
            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-2">
                        <Label for="payment-months">Meses</Label>
                        <select
                            id="payment-months"
                            v-model.number="form.months"
                            class="h-10 rounded-xl border-[2.5px] border-ink bg-card px-3 text-sm font-semibold"
                        >
                            <option
                                v-for="months in monthOptions"
                                :key="months"
                                :value="months"
                            >
                                {{ months }}
                                {{ months === 1 ? 'mes' : 'meses' }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.months"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.months }}
                        </p>
                    </div>
                    <div class="flex flex-col gap-2">
                        <Label for="payment-amount">Monto (S/)</Label>
                        <Input
                            id="payment-amount"
                            v-model.number="form.amount"
                            type="number"
                            min="0"
                            step="0.01"
                            @input="amountTouched = true"
                        />
                        <p
                            v-if="form.errors.amount"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.amount }}
                        </p>
                    </div>
                </div>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-sm font-medium">Método</legend>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="method in paymentMethods"
                            :key="method.value"
                            class="cursor-pointer rounded-full border-[2.5px] border-ink px-3.5 py-1.5 text-sm font-bold transition-colors has-[:checked]:bg-ink has-[:checked]:text-paper has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-cobalt/50"
                        >
                            <input
                                v-model="form.method"
                                type="radio"
                                name="method"
                                :value="method.value"
                                class="sr-only"
                            />
                            {{ method.label }}
                        </label>
                    </div>
                    <p
                        v-if="form.errors.method"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.method }}
                    </p>
                </fieldset>

                <div class="flex flex-col gap-2">
                    <Label for="payment-reference">Referencia (opcional)</Label>
                    <Input
                        id="payment-reference"
                        v-model="form.reference"
                        placeholder="N.º de operación o nota"
                        maxlength="100"
                    />
                    <p
                        v-if="form.errors.reference"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.reference }}
                    </p>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancelar</Button
                    >
                    <Button type="submit" :disabled="form.processing"
                        >Registrar S/ {{ form.amount || 0 }}</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
