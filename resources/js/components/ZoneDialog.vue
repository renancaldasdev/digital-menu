<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    storeZone,
    updateZone,
} from '@/actions/App/Http/Controllers/DeliveryController';
import CheckoutField from '@/components/CheckoutField.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { centsToInput, parseMoney } from '@/lib/cart';
import type { PanelZone } from '@/types';

const props = defineProps<{ zone?: PanelZone }>();

const isOpen = ref(false);
const form = useForm({ name: '', fee: '' });
const errors = computed(() => form.errors as Record<string, string>);

function load() {
    form.clearErrors();
    form.name = props.zone?.name ?? '';
    form.fee = props.zone ? centsToInput(props.zone.fee_cents) : '';
}

function save() {
    form.transform(({ name, fee }) => ({
        name,
        fee_cents: parseMoney(fee),
        is_active: props.zone?.is_active ?? true,
    })).submit(props.zone ? updateZone(props.zone.id) : storeZone(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (isOpen.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="isOpen" @update:open="load">
        <DialogTrigger as-child><slot /></DialogTrigger>
        <DialogContent>
            <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle>{{
                        zone ? 'Editar bairro' : 'Novo bairro'
                    }}</DialogTitle>
                    <DialogDescription
                        >O cliente escolhe o bairro e vê a taxa ao finalizar o
                        pedido.</DialogDescription
                    >
                </DialogHeader>
                <CheckoutField
                    v-slot="field"
                    label="Bairro"
                    :error="errors.name"
                >
                    <input
                        v-model="form.name"
                        v-bind="field"
                        type="text"
                        maxlength="255"
                        placeholder="Ex.: Centro"
                    />
                </CheckoutField>
                <CheckoutField
                    v-slot="field"
                    label="Taxa de entrega (R$)"
                    :error="errors.fee_cents"
                >
                    <input
                        v-model="form.fee"
                        v-bind="field"
                        type="text"
                        inputmode="decimal"
                        placeholder="Ex.: 5,00 (ou 0 para grátis)"
                    />
                </CheckoutField>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary"
                            >Voltar</Button
                        >
                    </DialogClose>
                    <Button type="submit" :disabled="form.processing"
                        >Salvar</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
