<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { update } from '@/actions/App/Http/Controllers/OrderController';
import CheckoutField from '@/components/CheckoutField.vue';
import StatusChip from '@/components/StatusChip.vue';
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
import type { OrderSummary } from '@/types';

const props = defineProps<{ order: OrderSummary }>();

const form = useForm({ status: '', reason: '' });

function changeStatus(status: string) {
    form.status = status;
    form.patch(update.url(props.order.public_id), { preserveScroll: true });
}
</script>

<template>
    <article class="cd-order w-full" :aria-label="`Pedido ${order.number}`">
        <div>
            <div class="cd-order__head">
                <span class="cd-order__num">#{{ order.number }}</span>
                <StatusChip :variant="order.status_variant">{{
                    order.status
                }}</StatusChip>
            </div>
            <p class="cd-order__meta">{{ order.meta }}</p>
        </div>
        <ul class="cd-order__items">
            <li v-for="(item, index) in order.items" :key="index">
                {{ item }}
            </li>
        </ul>
        <ul>
            <li
                v-for="(detail, index) in order.details"
                :key="index"
                class="cd-order__meta break-words"
            >
                {{ detail }}
            </li>
        </ul>
        <div class="cd-order__foot">
            <span class="cd-order__total">{{ order.total }}</span>
            <button
                v-if="order.action"
                type="button"
                class="cd-btn"
                :class="
                    order.action.status === 'confirmed'
                        ? 'cd-btn--primary'
                        : 'cd-btn--secondary'
                "
                :aria-label="`${order.action.label}: pedido ${order.number}`"
                :disabled="form.processing"
                @click="changeStatus(order.action.status)"
            >
                {{ order.action.label }}
            </button>
        </div>
        <Dialog
            v-if="order.cancel_label"
            @update:open="form.resetAndClearErrors()"
        >
            <DialogTrigger as-child>
                <button
                    type="button"
                    class="cd-btn bg-(--danger-bg) text-(--danger-ink)"
                    :aria-label="`${order.cancel_label} ${order.number}`"
                    :disabled="form.processing"
                >
                    {{ order.cancel_label }}
                </button>
            </DialogTrigger>
            <DialogContent>
                <form
                    class="flex flex-col gap-4"
                    novalidate
                    @submit.prevent="changeStatus('cancelled')"
                >
                    <DialogHeader>
                        <DialogTitle
                            >{{ order.cancel_label }} #{{
                                order.number
                            }}?</DialogTitle
                        >
                        <DialogDescription>
                            Esta ação não pode ser desfeita. O pedido sai do
                            painel e aparece como cancelado para o cliente.
                        </DialogDescription>
                    </DialogHeader>
                    <CheckoutField
                        v-slot="field"
                        label="Motivo (só a loja vê)"
                        :error="form.errors.reason"
                    >
                        <input
                            v-model="form.reason"
                            v-bind="field"
                            type="text"
                            maxlength="255"
                            placeholder="Ex.: acabou um item"
                        />
                    </CheckoutField>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="secondary"
                                >Voltar</Button
                            >
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="form.processing"
                        >
                            {{ order.cancel_label }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </article>
</template>
