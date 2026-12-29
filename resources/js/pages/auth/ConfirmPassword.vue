<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import PasskeyVerify from '@/components/PasskeyVerify.vue';

defineOptions({
    layout: {
        title: 'Confirme sua senha',
        description: 'Por segurança, confirme sua senha para continuar.',
    },
});
</script>

<template>
    <Head title="Confirme sua senha" />

    <PasskeyVerify
        :routes="{
            options: confirmOptions(),
            submit: confirmStore(),
        }"
        label="Confirmar com chave de acesso"
        loading-label="Confirmando..."
        separator="ou confirme com a senha"
    />

    <Form
        v-bind="store.form()"
        reset-on-success
        v-slot="{ errors, processing }"
    >
        <div class="space-y-6">
            <div class="grid gap-2">
                <Label for="password">Senha</Label>
                <PasswordInput
                    class="h-12 bg-surface"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    autofocus
                />

                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center">
                <button
                    type="submit"
                    :disabled="processing"
                    data-test="confirm-password-button"
                    class="cd-btn cd-btn--primary h-13 w-full text-base disabled:opacity-50"
                >
                    <Spinner v-if="processing" />
                    Confirmar senha
                </button>
            </div>
        </div>
    </Form>
</template>
