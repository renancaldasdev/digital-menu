<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';

const props = defineProps<{
    label: string;
    /** Photo already saved. */
    url: string | null;
    error?: string;
    previewClass?: string;
}>();

const photo = defineModel<File | null>('photo', { required: true });
const removed = defineModel<boolean>('removed', { required: true });

const preview = ref<string | null>(null);
const shownUrl = computed(
    () => preview.value ?? (removed.value ? null : props.url),
);

function clearPreview() {
    if (preview.value) {
        URL.revokeObjectURL(preview.value);
    }

    preview.value = null;
}

watch(photo, (file) => {
    clearPreview();
    preview.value = file ? URL.createObjectURL(file) : null;
});
onUnmounted(clearPreview);

function choose(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (file) {
        photo.value = file;
        removed.value = false;
    }

    // Lets the same file be picked again after it was removed.
    input.value = '';
}

function remove() {
    photo.value = null;
    removed.value = true;
}
</script>

<template>
    <div role="group" :aria-label="label" class="flex items-center gap-4">
        <img
            v-if="shownUrl"
            :src="shownUrl"
            :alt="label"
            class="cd-product__photo shrink-0"
            :class="previewClass ?? 'object-cover'"
        />
        <div v-else class="cd-product__photo shrink-0" :class="previewClass">
            Foto
        </div>
        <div class="flex flex-col items-start gap-2">
            <p class="t-label">{{ label }}</p>
            <div class="flex flex-wrap gap-2">
                <label
                    class="cd-btn cd-btn--secondary cursor-pointer focus-within:outline-3 focus-within:outline-(--focus)"
                >
                    {{ shownUrl ? 'Trocar' : 'Escolher' }}
                    <span class="sr-only">{{ label }}</span>
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="choose"
                    />
                </label>
                <button
                    v-if="shownUrl"
                    type="button"
                    class="cd-btn bg-(--danger-bg) text-(--danger-ink)"
                    :aria-label="`Remover ${label}`"
                    @click="remove"
                >
                    Remover
                </button>
            </div>
            <p v-if="error" class="t-caption text-(--danger-ink)" role="alert">
                {{ error }}
            </p>
            <p v-else class="t-caption text-ink-muted">
                JPG, PNG ou WebP, até 5 MB.
            </p>
        </div>
    </div>
</template>
