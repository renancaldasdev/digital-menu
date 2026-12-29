<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/CategoryController';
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
import type { PanelCategory } from '@/types';

const props = defineProps<{ category?: PanelCategory }>();

const isOpen = ref(false);
const form = useForm({ name: '', is_active: true });

function load() {
    form.clearErrors();
    form.name = props.category?.name ?? '';
    form.is_active = props.category?.is_active ?? true;
}

function save() {
    form.submit(props.category ? update(props.category.id) : store(), {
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
                        category ? 'Editar categoria' : 'Nova categoria'
                    }}</DialogTitle>
                    <DialogDescription
                        >As categorias organizam o seu
                        cardápio.</DialogDescription
                    >
                </DialogHeader>
                <CheckoutField
                    v-slot="field"
                    label="Nome"
                    :error="form.errors.name"
                >
                    <input
                        v-model="form.name"
                        v-bind="field"
                        type="text"
                        maxlength="255"
                        placeholder="Ex.: Pizzas"
                    />
                </CheckoutField>
                <label
                    class="t-body flex min-h-(--touch-min) cursor-pointer items-center gap-3"
                >
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-5 accent-(--brand)"
                    />
                    Mostrar no cardápio
                </label>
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
