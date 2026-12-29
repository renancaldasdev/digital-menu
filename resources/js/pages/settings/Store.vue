<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { update } from '@/actions/App/Http/Controllers/Settings/StoreController';
import CheckoutField from '@/components/CheckoutField.vue';
import Heading from '@/components/Heading.vue';
import StoreAppearanceForm from '@/components/StoreAppearanceForm.vue';
import { Button } from '@/components/ui/button';
import { edit } from '@/routes/store';

type Field =
    | 'name'
    | 'description'
    | 'whatsapp'
    | 'zip_code'
    | 'street'
    | 'number'
    | 'neighborhood'
    | 'city'
    | 'state';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Loja', href: edit() }] },
});

const props = defineProps<{
    details: Record<Field, string | null>;
    appearance: InstanceType<
        typeof StoreAppearanceForm
    >['$props']['appearance'];
}>();

const form = useForm({ ...props.details });
</script>

<template>
    <Head title="Loja" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Loja"
            description="Os dados que identificam a sua loja"
        />

        <form
            class="flex flex-col gap-4"
            novalidate
            @submit.prevent="form.submit(update(), { preserveScroll: true })"
        >
            <CheckoutField
                v-slot="field"
                label="Nome da loja"
                :error="form.errors.name"
            >
                <input
                    v-model="form.name"
                    v-bind="field"
                    type="text"
                    maxlength="255"
                    placeholder="Ex.: Forno & Brasa"
                />
            </CheckoutField>
            <CheckoutField
                v-slot="field"
                label="Descrição (opcional)"
                :error="form.errors.description"
            >
                <textarea
                    v-model="form.description"
                    v-bind="field"
                    maxlength="500"
                    class="min-h-24 py-3"
                    placeholder="Ex.: Pizzas no forno a lenha"
                />
            </CheckoutField>
            <CheckoutField
                v-slot="field"
                label="WhatsApp"
                :error="form.errors.whatsapp"
            >
                <input
                    v-model="form.whatsapp"
                    v-bind="field"
                    type="text"
                    inputmode="tel"
                    placeholder="(00) 00000-0000"
                />
            </CheckoutField>
            <h3 class="t-product-name mt-2">Endereço (opcional)</h3>
            <div class="grid grid-cols-2 gap-4">
                <CheckoutField
                    v-slot="field"
                    label="CEP"
                    :error="form.errors.zip_code"
                >
                    <input
                        v-model="form.zip_code"
                        v-bind="field"
                        type="text"
                        inputmode="numeric"
                        placeholder="00000-000"
                    />
                </CheckoutField>
                <CheckoutField
                    v-slot="field"
                    label="Número"
                    :error="form.errors.number"
                >
                    <input
                        v-model="form.number"
                        v-bind="field"
                        type="text"
                        maxlength="20"
                        placeholder="Ex.: 120"
                    />
                </CheckoutField>
            </div>
            <CheckoutField
                v-slot="field"
                label="Rua"
                :error="form.errors.street"
            >
                <input
                    v-model="form.street"
                    v-bind="field"
                    type="text"
                    maxlength="255"
                    placeholder="Ex.: Rua das Flores"
                />
            </CheckoutField>
            <CheckoutField
                v-slot="field"
                label="Bairro"
                :error="form.errors.neighborhood"
            >
                <input
                    v-model="form.neighborhood"
                    v-bind="field"
                    type="text"
                    maxlength="255"
                    placeholder="Ex.: Centro"
                />
            </CheckoutField>
            <div class="grid grid-cols-2 gap-4">
                <CheckoutField
                    v-slot="field"
                    label="Cidade"
                    :error="form.errors.city"
                >
                    <input
                        v-model="form.city"
                        v-bind="field"
                        type="text"
                        maxlength="255"
                        placeholder="Ex.: São Paulo"
                    />
                </CheckoutField>
                <CheckoutField
                    v-slot="field"
                    label="Estado (sigla)"
                    :error="form.errors.state"
                >
                    <input
                        v-model="form.state"
                        v-bind="field"
                        type="text"
                        maxlength="2"
                        placeholder="Ex.: SP"
                    />
                </CheckoutField>
            </div>
            <Button type="submit" class="self-start" :disabled="form.processing"
                >Salvar</Button
            >
        </form>
    </div>

    <StoreAppearanceForm :appearance="appearance" />
</template>
