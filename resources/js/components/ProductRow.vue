<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { markOpenedFromMenu } from '@/lib/storeNavigation';
import type { CatalogProduct } from '@/types';

defineProps<{ product: CatalogProduct }>();
</script>

<template>
    <li class="cd-product relative last:border-b-0">
        <div class="cd-product__body">
            <h3 class="cd-product__name">
                <!-- The link covers the whole row, photo included. -->
                <Link
                    :href="`/products/${product.id}`"
                    class="outline-none after:absolute after:inset-0 after:z-1 focus-visible:after:outline-3 focus-visible:after:outline-(--focus)"
                    @click="markOpenedFromMenu"
                    >{{ product.name }}</Link
                >
            </h3>
            <p v-if="product.description" class="cd-product__desc line-clamp-2">
                {{ product.description }}
            </p>
            <p class="cd-product__price">{{ product.price }}</p>
        </div>
        <div class="cd-product__media">
            <img
                v-if="product.image_url"
                :src="product.image_url"
                :alt="product.name"
                class="cd-product__photo object-cover"
                loading="lazy"
            />
            <div v-else class="cd-product__photo">Foto</div>
            <span class="cd-icon-btn cd-product__add" aria-hidden="true">
                <Plus class="size-4.5" :stroke-width="2.5" />
            </span>
        </div>
    </li>
</template>
