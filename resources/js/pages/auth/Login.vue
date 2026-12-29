<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Entre na sua loja',
        description: 'Acompanhe os pedidos e cuide do seu cardápio.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Entrar" />

    <div
        v-if="status"
        class="mb-4 text-sm font-medium text-(--success-ink)"
        role="status"
    >
        {{ status }}
    </div>

    <PasskeyVerify />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-4"
    >
        <div class="grid gap-1.5">
            <Label for="email">E-mail</Label>
            <Input
                id="email"
                type="email"
                name="email"
                required
                v-focus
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
                autocomplete="current-password"
                class="h-12 bg-surface"
            />
            <InputError :message="errors.password" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-x-4">
            <Label for="remember" class="min-h-11">
                <Checkbox id="remember" name="remember" class="size-5" />
                Continuar conectado
            </Label>
            <TextLink
                v-if="canResetPassword"
                :href="request()"
                class="flex min-h-11 items-center text-sm"
            >
                Esqueceu a senha?
            </TextLink>
        </div>

        <button
            type="submit"
            class="cd-btn cd-btn--primary h-13 w-full text-base disabled:opacity-50"
            :disabled="processing"
            data-test="login-button"
        >
            <Spinner v-if="processing" />
            Entrar
        </button>

        <p class="text-center text-sm text-ink-muted">
            Ainda não tem conta?
            <Link
                :href="register()"
                class="inline-flex min-h-11 items-center font-bold text-brand"
                >Criar minha loja</Link
            >
        </p>
    </Form>
</template>
