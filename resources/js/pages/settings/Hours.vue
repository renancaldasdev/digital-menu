<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { computed } from 'vue';
import { update } from '@/actions/App/Http/Controllers/Settings/BusinessHourController';
import CheckoutField from '@/components/CheckoutField.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { edit } from '@/routes/hours';

type Shift = { opens_at: string; closes_at: string };

defineOptions({
    layout: { breadcrumbs: [{ title: 'Horários', href: edit() }] },
});

const props = defineProps<{ shifts: (Shift & { weekday: number })[] }>();

/** Weekday numbers of the server: 0 is Sunday. */
const DAYS = [
    [1, 'Segunda'],
    [2, 'Terça'],
    [3, 'Quarta'],
    [4, 'Quinta'],
    [5, 'Sexta'],
    [6, 'Sábado'],
    [0, 'Domingo'],
] as const;

const newShift = (): Shift => ({ opens_at: '18:00', closes_at: '23:00' });

const form = useForm({
    follows_hours: props.shifts.length > 0,
    days: DAYS.map(([weekday, name]) => ({
        weekday,
        name,
        shifts: props.shifts
            .filter((shift) => shift.weekday === weekday)
            .map(({ opens_at, closes_at }) => ({ opens_at, closes_at })),
    })),
});
type Day = (typeof form.days)[number];

// The server receives one flat list of shifts.
const errors = computed(() => form.errors as Record<string, string>);

function shiftError(day: Day, index: number, field: keyof Shift) {
    const before = form.days
        .slice(0, form.days.indexOf(day))
        .reduce((total, { shifts }) => total + shifts.length, 0);

    return errors.value[`shifts.${before + index}.${field}`];
}

function setShifts(day: Day, shifts: Shift[]) {
    day.shifts = shifts;
    // The errors point to positions that have just changed.
    form.clearErrors();
}

function copyToAll(source: Day) {
    form.days.forEach((day) =>
        setShifts(
            day,
            source.shifts.map((shift) => ({ ...shift })),
        ),
    );
}

const endsNextDay = ({ opens_at, closes_at }: Shift) =>
    Boolean(opens_at && closes_at) &&
    closes_at <= opens_at &&
    closes_at !== '00:00';

function save() {
    form.transform(({ follows_hours, days }) => ({
        follows_hours,
        shifts: days.flatMap(({ weekday, shifts }) =>
            shifts.map((shift) => ({ weekday, ...shift })),
        ),
    })).submit(update(), { preserveScroll: true });
}
</script>

<template>
    <Head title="Horários" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Horários de funcionamento"
            description="Quando a loja recebe pedidos"
        />

        <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
            <div
                class="cd-seg"
                role="group"
                aria-label="Como a loja abre e fecha"
            >
                <button
                    type="button"
                    :aria-pressed="form.follows_hours"
                    @click="form.follows_hours = true"
                >
                    Seguir os horários
                </button>
                <button
                    type="button"
                    :aria-pressed="!form.follows_hours"
                    @click="form.follows_hours = false"
                >
                    Só pelo interruptor
                </button>
            </div>
            <p class="t-caption text-ink-muted">
                {{
                    form.follows_hours
                        ? 'A loja recebe pedidos nos horários abaixo, enquanto o interruptor do menu estiver ligado. Desligue o interruptor para fechar antes da hora.'
                        : 'A loja recebe pedidos sempre que o interruptor do menu estiver ligado, em qualquer dia e hora.'
                }}
            </p>

            <ul
                v-if="form.follows_hours"
                class="rounded-(--radius-xl) border border-line bg-surface"
            >
                <li
                    v-for="day in form.days"
                    :key="day.weekday"
                    class="flex flex-col gap-3 border-b border-line p-4 last:border-b-0"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <label
                            class="t-body-strong flex min-h-(--touch-min) cursor-pointer items-center gap-3"
                        >
                            <input
                                type="checkbox"
                                class="size-5 accent-(--brand)"
                                :checked="day.shifts.length > 0"
                                @change="
                                    setShifts(
                                        day,
                                        day.shifts.length ? [] : [newShift()],
                                    )
                                "
                            />
                            {{ day.name }}
                        </label>
                        <span
                            v-if="day.shifts.length === 0"
                            class="t-body text-ink-muted"
                            >Fechada</span
                        >
                        <button
                            v-else
                            type="button"
                            class="cd-btn cd-btn--ghost"
                            :aria-label="`Copiar os horários de ${day.name} para todos os dias`"
                            @click="copyToAll(day)"
                        >
                            Copiar para todos
                        </button>
                    </div>
                    <div
                        v-for="(shift, index) in day.shifts"
                        :key="index"
                        role="group"
                        :aria-label="`${day.name}, turno ${index + 1}`"
                    >
                        <div class="flex items-start gap-2">
                            <CheckoutField
                                v-slot="field"
                                class="flex-1"
                                label="Abre às"
                                :error="shiftError(day, index, 'opens_at')"
                            >
                                <input
                                    v-model="shift.opens_at"
                                    v-bind="field"
                                    type="time"
                                />
                            </CheckoutField>
                            <CheckoutField
                                v-slot="field"
                                class="flex-1"
                                label="Fecha às"
                                :error="shiftError(day, index, 'closes_at')"
                            >
                                <input
                                    v-model="shift.closes_at"
                                    v-bind="field"
                                    type="time"
                                />
                            </CheckoutField>
                            <button
                                type="button"
                                class="cd-btn cd-btn--ghost mt-6 text-(--danger-ink)"
                                :aria-label="`Remover o turno ${index + 1} de ${day.name}`"
                                @click="
                                    setShifts(
                                        day,
                                        day.shifts.toSpliced(index, 1),
                                    )
                                "
                            >
                                <X class="size-5" aria-hidden="true" />
                            </button>
                        </div>
                        <p
                            v-if="endsNextDay(shift)"
                            class="t-caption mt-1 text-ink-muted"
                        >
                            Fecha na madrugada do dia seguinte.
                        </p>
                    </div>
                    <button
                        v-if="day.shifts.length"
                        type="button"
                        class="cd-btn cd-btn--secondary self-start"
                        :aria-label="`Adicionar turno em ${day.name}`"
                        @click="setShifts(day, [...day.shifts, newShift()])"
                    >
                        <Plus class="size-5" aria-hidden="true" />
                        Adicionar turno
                    </button>
                </li>
            </ul>
            <p
                v-if="errors.shifts"
                class="t-caption text-(--danger-ink)"
                role="alert"
            >
                {{ errors.shifts }}
            </p>

            <Button type="submit" class="self-start" :disabled="form.processing"
                >Salvar</Button
            >
        </form>
    </div>
</template>
