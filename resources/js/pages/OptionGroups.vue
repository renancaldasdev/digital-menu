<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import {
    availability,
    destroy,
    move,
} from '@/actions/App/Http/Controllers/OptionGroupController';
import ConfirmDelete from '@/components/ConfirmDelete.vue';
import MoveButtons from '@/components/MoveButtons.vue';
import OptionGroupDialog from '@/components/OptionGroupDialog.vue';
import ToggleSwitch from '@/components/ToggleSwitch.vue';
import { ruleLabel } from '@/lib/cart';
import { index } from '@/routes/option-groups';
import type { LinkableCategory, PanelOptionGroup } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Tamanhos e adicionais', href: index() }],
    },
});

defineProps<{
    groups: PanelOptionGroup[];
    categories: LinkableCategory[];
}>();

function setAvailable(optionId: string, isActive: boolean) {
    router.patch(
        availability.url(optionId),
        { is_active: isActive },
        { preserveScroll: true },
    );
}

function usageLabel({ product_ids: ids }: PanelOptionGroup) {
    if (ids.length === 0) {
        return 'Nenhum produto usa';
    }

    return ids.length === 1
        ? 'Usado em 1 produto'
        : `Usado em ${ids.length} produtos`;
}
</script>

<template>
    <Head title="Tamanhos e adicionais" />

    <div class="flex flex-1 flex-col gap-6 p-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="t-display">Tamanhos e adicionais</h1>
                <p class="t-body text-ink-muted">
                    O que o cliente escolhe em cada produto. O mesmo grupo pode
                    servir para vários produtos.
                </p>
            </div>
            <OptionGroupDialog v-if="groups.length" :categories="categories">
                <button type="button" class="cd-btn cd-btn--primary">
                    <Plus class="size-5" aria-hidden="true" />
                    Novo grupo
                </button>
            </OptionGroupDialog>
        </header>

        <div
            v-if="groups.length === 0"
            class="flex flex-col items-start gap-4 rounded-(--radius-xl) border border-line bg-surface p-6"
        >
            <div>
                <h2 class="t-title">Crie o primeiro grupo</h2>
                <p class="t-body mt-1 text-ink-muted">
                    Por exemplo, Tamanho com Média e Grande, ou Adicionais com
                    Bacon e Queijo.
                </p>
            </div>
            <OptionGroupDialog :categories="categories">
                <button type="button" class="cd-btn cd-btn--primary">
                    Criar grupo
                </button>
            </OptionGroupDialog>
        </div>

        <section
            v-for="(group, position) in groups"
            :key="group.id"
            class="rounded-(--radius-xl) border border-line bg-surface"
            :aria-label="`Grupo ${group.name}`"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-line p-4"
            >
                <div class="min-w-0">
                    <h2 class="t-title break-words">{{ group.name }}</h2>
                    <p class="t-caption text-ink-muted">
                        {{ ruleLabel(group) }} · {{ usageLabel(group) }}
                    </p>
                    <p
                        v-if="!group.can_be_fulfilled"
                        class="t-caption text-(--danger-ink)"
                    >
                        Faltam opções disponíveis para o cliente escolher.
                        <template v-if="group.product_ids.length"
                            >Os produtos deste grupo estão fora do
                            cardápio.</template
                        >
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <MoveButtons
                        :name="`o grupo ${group.name}`"
                        :url="move.url(group.id)"
                        :is-first="position === 0"
                        :is-last="position === groups.length - 1"
                    />
                    <OptionGroupDialog :categories="categories" :group="group">
                        <button
                            type="button"
                            class="cd-btn cd-btn--secondary"
                            :aria-label="`Editar ${group.name}`"
                        >
                            Editar
                        </button>
                    </OptionGroupDialog>
                    <ConfirmDelete
                        :title="`Excluir ${group.name}?`"
                        description="Esta ação não pode ser desfeita. Só dá para excluir um grupo que nenhum produto usa. Os pedidos antigos não mudam."
                        :url="destroy.url(group.id)"
                    >
                        <button
                            type="button"
                            class="cd-btn bg-(--danger-bg) text-(--danger-ink)"
                            :aria-label="`Excluir ${group.name}`"
                        >
                            Excluir
                        </button>
                    </ConfirmDelete>
                </div>
            </div>
            <ul class="grid gap-x-8 px-4 py-2 md:grid-cols-2">
                <li
                    v-for="option in group.options"
                    :key="option.id"
                    class="t-body flex items-center gap-3 py-1"
                >
                    <ToggleSwitch
                        :checked="option.is_active"
                        :label="`${option.name} disponível`"
                        @change="setAvailable(option.id, $event)"
                    />
                    <span class="min-w-0 flex-1 break-words">{{
                        option.name
                    }}</span>
                    <span v-if="!option.is_active" class="cd-chip"
                        >Pausado</span
                    >
                    <span class="t-body-strong text-nowrap">{{
                        option.price_cents
                            ? `+ ${option.price}`
                            : 'Sem acréscimo'
                    }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
