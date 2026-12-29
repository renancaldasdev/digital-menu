<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Bike,
    ClipboardList,
    ExternalLink,
    ListPlus,
    Settings,
    UtensilsCrossed,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import StoreSwitch from '@/components/StoreSwitch.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { catalog, dashboard } from '@/routes';
import { edit as editDelivery } from '@/routes/delivery';
import { index as optionGroups } from '@/routes/option-groups';
import { edit as editStore } from '@/routes/store';
import type { NavItem } from '@/types';

const page = usePage();

const mainNavItems: NavItem[] = [
    {
        title: 'Pedidos',
        href: dashboard(),
        icon: ClipboardList,
    },
    {
        title: 'Cardápio',
        href: catalog(),
        icon: UtensilsCrossed,
    },
    {
        title: 'Tamanhos e adicionais',
        href: optionGroups(),
        icon: ListPlus,
    },
    {
        title: 'Entrega',
        href: editDelivery(),
        icon: Bike,
    },
    {
        title: 'Configurações',
        href: editStore(),
        icon: Settings,
    },
];

const footerNavItems = computed<NavItem[]>(() =>
    page.props.store
        ? [
              {
                  title: 'Ver cardápio',
                  href: page.props.store.menu_url,
                  icon: ExternalLink,
              },
          ]
        : [],
);
</script>

<template>
    <Sidebar collapsible="icon">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <StoreSwitch />
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
