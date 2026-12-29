<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    baseDomain: string;
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Crie a sua loja',
        description: 'Leva poucos minutos. Você monta o cardápio depois.',
    },
});

const storeName = ref('');
const customSlug = ref<string>();

// Follows the store name until the merchant types an address of their own.
const slug = computed({
    get: () => customSlug.value ?? slugify(storeName.value),
    set: (value) => (customSlug.value = value.toLowerCase()),
});

function slugify(text: string): string {
    return text
        .normalize('NFD')
        .replace(/\p{M}/gu, '')
        .toLowerCase()
        .replace(/&/g, ' e ')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-/, '')
        .slice(0, 63)
        .replace(/-$/, '');
}
</script>

<template>
    <Head title="Criar loja" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-4"
    >
        <div class="grid gap-1.5">
            <Label for="store_name">Nome da loja</Label>
            <Input
                id="store_name"
                v-model="storeName"
                type="text"
                name="store_name"
                required
                maxlength="255"
                v-focus
                autocomplete="organization"
                placeholder="Ex.: Forno &amp; Brasa"
                class="h-12 bg-surface"
            />
            <InputError :message="errors.store_name" />
        </div>

        <div
            class="grid gap-1.5 rounded-(--radius-md) border border-dashed border-line bg-surface px-3.5 py-3"
        >
            <Label for="slug">Seu cardápio ficará em</Label>
            <div class="flex flex-wrap items-center gap-x-1">
                <Input
                    id="slug"
                    v-model="slug"
                    type="text"
                    name="slug"
                    required
                    maxlength="63"
                    autocomplete="off"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="nome-da-loja"
                    aria-describedby="slug-hint"
                    class="h-11 min-w-40 flex-1 font-bold"
                />
                <span class="text-sm font-bold break-all"
                    >.{{ baseDomain }}</span
                >
            </div>
            <p id="slug-hint" class="t-caption text-ink-muted">
                Confira bem: este endereço não poderá ser alterado depois.
            </p>
            <InputError :message="errors.slug" />
        </div>

        <div class="grid gap-1.5">
            <Label for="whatsapp">WhatsApp da loja</Label>
            <Input
                id="whatsapp"
                type="tel"
                name="whatsapp"
                required
                autocomplete="tel-national"
                placeholder="(00) 00000-0000"
                class="h-12 bg-surface"
            />
            <InputError :message="errors.whatsapp" />
        </div>

        <div class="grid gap-1.5">
            <Label for="email">E-mail</Label>
            <Input
                id="email"
                type="email"
                name="email"
                required
                autocomplete="email"
                placeholder="voce@exemplo.com"
                class="h-12 bg-surface"
            />
            <InputError :message="errors.email" />
        </div>

        <div class="grid gap-1.5">
            <Label for="password">Senha</Label>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="new-password"
                :passwordrules="passwordRules"
                aria-describedby="password-hint"
                class="h-12 bg-surface"
            />
            <p id="password-hint" class="t-caption text-ink-muted">
                Mínimo de 8 caracteres, com maiúscula, minúscula, número e
                símbolo.
            </p>
            <InputError :message="errors.password" />
        </div>

        <button
            type="submit"
            class="cd-btn cd-btn--primary h-13 w-full text-base disabled:opacity-50"
            :disabled="processing"
            data-test="register-user-button"
        >
            <Spinner v-if="processing" />
            Criar minha loja
        </button>

        <p class="text-center text-sm text-ink-muted">
            Já tem conta?
            <Link
                :href="login()"
                class="inline-flex min-h-11 items-center font-bold text-brand"
                >Entrar</Link
            >
        </p>
    </Form>
</template>
