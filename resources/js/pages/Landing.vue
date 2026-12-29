<script setup lang="ts">
// Design reference: canvas "Ideias de front-end - Cardápio Digital" > page "Landing page".
import { Head } from '@inertiajs/vue3';
import {
    Bell,
    Link2,
    ListChecks,
    MessageSquare,
    Smartphone,
    Truck,
} from '@lucide/vue';

defineProps<{
    registerUrl: string;
    loginUrl: string;
    baseDomain: string;
    demoUrl: string | null;
    demoLogin: { email: string; password: string } | null;
}>();

const steps = [
    {
        title: 'Monte seu cardápio',
        text: 'Cadastre categorias, produtos, fotos, tamanhos e adicionais.',
    },
    {
        title: 'Divulgue seu link',
        text: 'Cada loja ganha um endereço próprio para colocar no Instagram e no WhatsApp.',
        showUrl: true,
    },
    {
        title: 'Receba e acompanhe',
        text: 'Os pedidos chegam no painel com aviso sonoro, e o cliente acompanha o status.',
    },
];

const features = [
    {
        title: 'Tamanhos e adicionais',
        text: 'Grupos de opções obrigatórias ou opcionais, reaproveitados em vários produtos.',
        icon: ListChecks,
    },
    {
        title: 'Entrega por bairro e retirada',
        text: 'Defina taxa por bairro, pedido mínimo e tempo estimado.',
        icon: Truck,
    },
    {
        title: 'Painel em tempo real',
        text: 'Aviso sonoro de novo pedido e troca de status com um toque.',
        icon: Bell,
    },
    {
        title: 'Link próprio da loja',
        text: 'Um endereço fácil de lembrar, com prévia bonita no WhatsApp.',
        icon: Link2,
    },
    {
        title: 'Pedido no WhatsApp',
        text: 'O cliente envia o pedido pronto e a loja confirma na conversa.',
        icon: MessageSquare,
    },
    {
        title: 'Acompanhamento do pedido',
        text: 'O cliente vê em que etapa o pedido está, sem precisar perguntar.',
        icon: Smartphone,
    },
];

const phoneProducts = [
    { name: 'Margherita', price: 'R$ 42,00' },
    { name: 'Calabresa', price: 'R$ 46,00' },
    { name: 'Quatro Queijos', price: 'R$ 52,00' },
];

const sampleOrders = [
    {
        number: 124,
        chipClass: 'cd-chip--warning',
        status: 'Novo pedido',
        meta: 'há 1 min · Entrega · Centro',
        items: ['1× Margherita · Média', '1× Calabresa · Média'],
        total: 'R$ 92,00',
        action: 'Aceitar',
        actionClass: 'cd-btn--primary',
    },
    {
        number: 123,
        chipClass: 'cd-chip--info',
        status: 'Em preparo',
        meta: 'há 18 min · Retirada',
        items: ['1× Frango com Catupiry · Média'],
        total: 'R$ 50,00',
        action: 'Pronto para retirada',
        actionClass: 'cd-btn--secondary',
    },
];
</script>

<template>
    <Head title="Cardápio digital para delivery">
        <meta
            head-key="description"
            name="description"
            content="Monte o cardápio com fotos e adicionais, divulgue um link só seu e acompanhe cada pedido em um painel em tempo real."
        />
    </Head>

    <div class="bg-canvas text-ink">
        <header
            class="mx-auto flex min-h-18 max-w-280 flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6"
        >
            <span class="t-title text-brand">Cardápio Digital</span>
            <nav class="flex items-center gap-2" aria-label="Principal">
                <a
                    href="#como"
                    class="cd-btn cd-btn--ghost hidden text-ink md:inline-flex"
                    >Como funciona</a
                >
                <a
                    href="#recursos"
                    class="cd-btn cd-btn--ghost hidden text-ink md:inline-flex"
                    >Recursos</a
                >
                <a :href="loginUrl" class="cd-btn cd-btn--ghost text-ink"
                    >Entrar</a
                >
                <a
                    :href="registerUrl"
                    class="cd-btn cd-btn--primary hidden sm:inline-flex"
                    >Criar meu cardápio</a
                >
            </nav>
        </header>

        <main>
            <section
                class="mx-auto grid max-w-280 items-center gap-10 px-4 pt-8 pb-18 sm:px-6 sm:pt-12 lg:grid-cols-2"
            >
                <div class="flex flex-col items-start gap-5">
                    <span
                        class="t-label rounded-full bg-brand-tint px-2.5 py-1.5 text-brand-tint-ink"
                        >Para restaurantes, lanchonetes e delivery</span
                    >
                    <h1
                        class="text-4xl font-extrabold tracking-tight sm:text-5xl"
                    >
                        Seu cardápio no ar hoje. Pedidos direto no seu WhatsApp.
                    </h1>
                    <p class="max-w-lg text-lg text-ink-muted">
                        Monte o cardápio com fotos e adicionais, divulgue um
                        link só seu e acompanhe cada pedido em um painel em
                        tempo real.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <a
                            :href="registerUrl"
                            class="cd-btn cd-btn--primary h-13 px-6.5 text-base"
                            >Criar meu cardápio</a
                        >
                        <a
                            v-if="demoUrl"
                            :href="demoUrl"
                            class="cd-btn cd-btn--secondary h-13 px-6.5 text-base"
                            >Ver cardápio de exemplo</a
                        >
                    </div>
                    <span class="t-caption text-ink-muted"
                        >Sem instalar nada. Funciona direto no celular do seu
                        cliente.</span
                    >
                    <section
                        v-if="demoUrl && demoLogin"
                        aria-labelledby="demo-title"
                        class="flex w-full max-w-lg flex-col gap-3 rounded-(--radius-xl) border border-line bg-surface p-5"
                    >
                        <h2 id="demo-title" class="t-title">
                            Como testar a demonstração
                        </h2>
                        <ol
                            class="t-body flex list-decimal flex-col gap-2 pl-5"
                        >
                            <li>
                                Abra o cardápio de exemplo para ver a loja como
                                o seu cliente vê.
                            </li>
                            <li>
                                <a :href="loginUrl" class="font-bold underline"
                                    >Entre no painel</a
                                >
                                com o acesso de teste abaixo.
                            </li>
                        </ol>
                        <dl
                            class="t-body grid grid-cols-[auto_1fr] gap-x-3 gap-y-1"
                        >
                            <dt class="text-ink-muted">E-mail</dt>
                            <dd class="font-bold break-all select-all">
                                {{ demoLogin.email }}
                            </dd>
                            <dt class="text-ink-muted">Senha</dt>
                            <dd class="font-bold break-all select-all">
                                {{ demoLogin.password }}
                            </dd>
                        </dl>
                    </section>
                </div>

                <div class="flex justify-center" aria-hidden="true">
                    <div
                        class="flex h-135 w-70 flex-col overflow-hidden rounded-4xl border-8 border-ink"
                    >
                        <div
                            class="t-micro flex h-21 shrink-0 items-center justify-center bg-sand text-ink-muted"
                        >
                            Capa
                        </div>
                        <div
                            class="relative mx-3 -mt-5 flex flex-col gap-1.5 rounded-(--radius-bar) border border-line bg-surface p-3"
                        >
                            <span class="t-product-name"
                                >Forno &amp; Brasa</span
                            >
                            <div class="flex flex-wrap gap-1.5">
                                <span class="cd-chip cd-chip--success"
                                    >Aberto agora</span
                                >
                                <span class="cd-chip">35–45 min</span>
                            </div>
                        </div>
                        <div class="t-label flex gap-1.5 px-3 pt-3">
                            <span
                                class="rounded-full border border-brand bg-brand px-3 py-1 text-on-brand"
                                >Pizzas</span
                            >
                            <span
                                class="rounded-full border border-line bg-surface px-3 py-1"
                                >Massas</span
                            >
                            <span
                                class="rounded-full border border-line bg-surface px-3 py-1"
                                >Bebidas</span
                            >
                        </div>
                        <ul class="px-3 pt-1">
                            <li
                                v-for="product in phoneProducts"
                                :key="product.name"
                                class="flex justify-between gap-2.5 border-b border-line py-2.5"
                            >
                                <div class="flex flex-col">
                                    <span class="t-body-strong">{{
                                        product.name
                                    }}</span>
                                    <span class="t-caption text-ink-muted">{{
                                        product.price
                                    }}</span>
                                </div>
                                <span
                                    class="t-micro flex size-13 shrink-0 items-center justify-center rounded-(--radius-md) bg-sand text-ink-muted"
                                    >Foto</span
                                >
                            </li>
                        </ul>
                        <div
                            class="t-body-strong mx-3 mt-auto mb-3 flex h-11 shrink-0 items-center justify-between rounded-(--radius-md) bg-brand px-3.5 text-on-brand"
                        >
                            <span>2 itens</span><span>Ver carrinho</span>
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="como"
                class="mx-auto flex max-w-280 flex-col gap-8 px-4 py-14 sm:px-6"
            >
                <h2 class="max-w-xl text-2xl font-extrabold sm:text-3xl">
                    Do cadastro ao primeiro pedido em três passos
                </h2>
                <ol class="grid gap-5 md:grid-cols-3">
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="flex flex-col items-start gap-3 rounded-(--radius-xl) border border-line bg-surface p-6"
                    >
                        <span
                            class="t-product-name flex size-10 items-center justify-center rounded-full bg-brand text-on-brand"
                            aria-hidden="true"
                            >{{ index + 1 }}</span
                        >
                        <h3 class="t-title-lg">{{ step.title }}</h3>
                        <p class="text-base text-ink-muted">{{ step.text }}</p>
                        <span
                            v-if="step.showUrl"
                            class="cd-chip max-w-full break-all"
                            >nomedaloja.{{ baseDomain }}</span
                        >
                    </li>
                </ol>
            </section>

            <section
                id="recursos"
                class="mx-auto flex max-w-280 flex-col gap-8 px-4 pt-6 pb-18 sm:px-6"
            >
                <h2 class="max-w-xl text-2xl font-extrabold sm:text-3xl">
                    Tudo que o seu delivery precisa para começar
                </h2>
                <ul class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="feature in features"
                        :key="feature.title"
                        class="flex items-start gap-4 rounded-(--radius-xl) border border-line bg-surface p-5"
                    >
                        <span
                            class="flex size-11 shrink-0 items-center justify-center rounded-(--radius-lg) bg-brand-tint text-brand-tint-ink"
                        >
                            <component
                                :is="feature.icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <div class="flex flex-col gap-1">
                            <h3 class="t-title">{{ feature.title }}</h3>
                            <p class="text-sm text-ink-muted">
                                {{ feature.text }}
                            </p>
                        </div>
                    </li>
                </ul>
            </section>

            <section class="bg-brand-tint py-16">
                <div
                    class="mx-auto grid max-w-280 items-center gap-10 px-4 sm:px-6 lg:grid-cols-2"
                >
                    <div class="flex flex-col gap-4 text-brand-tint-ink">
                        <h2
                            class="max-w-xl text-2xl font-extrabold sm:text-3xl"
                        >
                            Controle cada pedido, do novo à entrega
                        </h2>
                        <p class="text-base">
                            Veja os pedidos por etapa, aceite com um toque e
                            avise o cliente de cada mudança. Pause um produto
                            que acabou e feche a loja quando quiser.
                        </p>
                    </div>
                    <div
                        class="pointer-events-none flex flex-col gap-3"
                        aria-hidden="true"
                    >
                        <div
                            v-for="order in sampleOrders"
                            :key="order.number"
                            class="cd-order w-full"
                        >
                            <div class="cd-order__head">
                                <span class="cd-order__num"
                                    >#{{ order.number }}</span
                                >
                                <span class="cd-chip" :class="order.chipClass">
                                    {{ order.status }}
                                </span>
                            </div>
                            <span class="cd-order__meta">{{ order.meta }}</span>
                            <ul class="cd-order__items">
                                <li v-for="item in order.items" :key="item">
                                    {{ item }}
                                </li>
                            </ul>
                            <div class="cd-order__foot">
                                <span class="cd-order__total">{{
                                    order.total
                                }}</span>
                                <span class="cd-btn" :class="order.actionClass">
                                    {{ order.action }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="mx-auto max-w-280 px-4 py-18 sm:px-6">
                <div
                    class="flex flex-col items-center gap-5 rounded-3xl bg-brand px-5 py-8 text-center text-on-brand sm:px-8 sm:py-12"
                >
                    <h2 class="max-w-xl text-2xl font-extrabold sm:text-3xl">
                        Pronto para receber o primeiro pedido?
                    </h2>
                    <p class="max-w-lg text-base">
                        Crie sua loja em poucos minutos e comece a divulgar o
                        link ainda hoje.
                    </p>
                    <a
                        :href="registerUrl"
                        class="cd-btn cd-btn--secondary h-13 px-6.5 text-base focus-visible:outline-on-brand"
                        >Criar meu cardápio</a
                    >
                </div>
            </section>
        </main>

        <footer
            class="mx-auto max-w-280 border-t border-line px-4 py-8 sm:px-6"
        >
            <span class="t-title text-brand">Cardápio Digital</span>
        </footer>
    </div>
</template>
