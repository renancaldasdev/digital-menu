<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { updateAppearance } from '@/actions/App/Http/Controllers/Settings/StoreController';
import Heading from '@/components/Heading.vue';
import PhotoField from '@/components/PhotoField.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    appearance: {
        logo_url: string | null;
        cover_url: string | null;
        brand_color: string | null;
    };
}>();

const form = useForm({
    logo: null as File | null,
    cover: null as File | null,
    remove_logo: false,
    remove_cover: false,
    brand_color: props.appearance.brand_color,
});

// The default color lives in the design tokens.
const defaultColor = ref('');
const color = computed(() => form.brand_color ?? defaultColor.value);

onMounted(() => {
    defaultColor.value = getComputedStyle(document.documentElement)
        .getPropertyValue('--brand')
        .trim();
});

function save() {
    // Files only travel in a POST, so the edit says its real method in the data.
    form.transform((data) => ({ ...data, _method: 'patch' })).post(
        updateAppearance.url(),
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () =>
                form.reset('logo', 'cover', 'remove_logo', 'remove_cover'),
        },
    );
}
</script>

<template>
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Aparência"
            description="Logo, capa e cor do seu cardápio"
        />
        <form class="flex flex-col gap-6" novalidate @submit.prevent="save">
            <PhotoField
                v-model:photo="form.logo"
                v-model:removed="form.remove_logo"
                label="Logo"
                :url="appearance.logo_url"
                :error="form.errors.logo"
                preview-class="object-contain"
            />
            <PhotoField
                v-model:photo="form.cover"
                v-model:removed="form.remove_cover"
                label="Capa do cardápio"
                :url="appearance.cover_url"
                :error="form.errors.cover"
                preview-class="w-48! object-cover"
            />
            <div class="flex flex-col items-start gap-2">
                <label class="t-label" for="brand_color">Cor da loja</label>
                <div class="flex flex-wrap items-center gap-3">
                    <input
                        id="brand_color"
                        type="color"
                        class="h-(--touch-min) w-20 cursor-pointer rounded-(--radius-md) border border-line bg-surface p-1 focus-visible:outline-3 focus-visible:outline-(--focus)"
                        :value="color"
                        :aria-invalid="Boolean(form.errors.brand_color)"
                        aria-describedby="brand_color_help"
                        @input="
                            form.brand_color = (
                                $event.target as HTMLInputElement
                            ).value
                        "
                    />
                    <span
                        class="cd-btn cd-btn--primary pointer-events-none"
                        :style="{ '--brand': color }"
                        aria-hidden="true"
                        >Adicionar</span
                    >
                    <button
                        v-if="form.brand_color"
                        type="button"
                        class="cd-btn cd-btn--secondary"
                        @click="form.brand_color = null"
                    >
                        Usar a cor padrão
                    </button>
                </div>
                <p
                    id="brand_color_help"
                    class="t-caption"
                    :class="
                        form.errors.brand_color
                            ? 'text-(--danger-ink)'
                            : 'text-ink-muted'
                    "
                    :role="form.errors.brand_color ? 'alert' : undefined"
                >
                    {{
                        form.errors.brand_color ??
                        'Aparece nos botões do cardápio.'
                    }}
                </p>
            </div>
            <Button type="submit" class="self-start" :disabled="form.processing"
                >Salvar aparência</Button
            >
        </form>
    </div>
</template>
