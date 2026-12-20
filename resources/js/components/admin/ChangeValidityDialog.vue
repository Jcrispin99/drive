<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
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
import { update } from '@/routes/admin/accounts/validity';

const props = defineProps<{
    account: {
        id: number;
        name: string;
        email: string;
        plan: string | null;
        endsAt: string | null;
        active: boolean;
    };
    timeZone: string;
}>();

const emit = defineEmits<{ close: [] }>();

// en-CA writes dates as YYYY-MM-DD, the format date inputs use.
const inputDate = (date: Date) =>
    date.toLocaleDateString('en-CA', { timeZone: props.timeZone });

const today = inputDate(new Date());

const open = ref(true);
const form = useForm({
    no_end: props.account.endsAt === null,
    ends_on:
        props.account.active && props.account.endsAt
            ? inputDate(new Date(props.account.endsAt))
            : '',
});

const choices = [
    { value: false, label: 'Hasta una fecha' },
    { value: true, label: 'Sin vencimiento' },
];

watch(open, (isOpen) => {
    if (!isOpen) {
        emit('close');
    }
});

function submit() {
    form.put(update.url({ user: props.account.id }), {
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
                <DialogTitle>Cambiar vigencia</DialogTitle>
                <DialogDescription>
                    {{ account.name }} · {{ account.email }}. Sigue en
                    {{ account.plan }}; solo cambia hasta cuándo puede entrar.
                </DialogDescription>
            </DialogHeader>
            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-sm font-medium">Acceso</legend>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="choice in choices"
                            :key="choice.label"
                            class="cursor-pointer rounded-full border-[2.5px] border-ink px-3.5 py-1.5 text-sm font-bold transition-colors has-[:checked]:bg-ink has-[:checked]:text-paper has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-cobalt/50"
                        >
                            <input
                                v-model="form.no_end"
                                type="radio"
                                name="no_end"
                                :value="choice.value"
                                class="sr-only"
                            />
                            {{ choice.label }}
                        </label>
                    </div>
                </fieldset>

                <div v-if="!form.no_end" class="flex flex-col gap-2">
                    <Label for="validity-ends-on">Último día con acceso</Label>
                    <Input
                        id="validity-ends-on"
                        v-model="form.ends_on"
                        type="date"
                        :min="today"
                        required
                    />
                    <p
                        v-if="form.errors.ends_on"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.ends_on }}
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
                        >Guardar vigencia</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
