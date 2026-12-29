<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Confirme seu e-mail',
        description:
            'Enviamos um link para o seu e-mail. Clique nele para liberar o painel.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Confirme seu e-mail" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-medium text-(--success-ink)"
    >
        Enviamos um novo link para o e-mail do seu cadastro.
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <button
            type="submit"
            :disabled="processing"
            class="cd-btn cd-btn--secondary h-13 w-full text-base disabled:opacity-50"
        >
            <Spinner v-if="processing" />
            Reenviar e-mail
        </button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            Sair
        </TextLink>
    </Form>
</template>
