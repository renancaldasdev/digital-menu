<script setup lang="ts">
import type { MenuProduct } from '@/types';

defineProps<{ product: MenuProduct }>();
</script>

<template>
    <li class="cd-product last:border-b-0">
        <div class="cd-product__body">
            <h3 class="cd-product__name">{{ product.name }}</h3>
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
        </div>
    </li>
</template>
