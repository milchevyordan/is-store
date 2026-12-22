<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextInput from '@/components/TextInput.vue';

export type ValueRow = {
    id?: number | null;
    value: string;
};

const values = defineModel<ValueRow[]>({ required: true });

defineProps<{
    errors: Record<string, string>;
}>();

const add = () => values.value.push({ id: null, value: '' });

const remove = (index: number) => values.value.splice(index, 1);

const move = (index: number, direction: -1 | 1) => {
    const target = index + direction;

    if (target < 0 || target >= values.value.length) {
        return;
    }

    const [row] = values.value.splice(index, 1);
    values.value.splice(target, 0, row);
};
</script>

<template>
    <div class="space-y-2">
        <div
            v-for="(row, index) in values"
            :key="row.id ?? `new-${index}`"
        >
            <div class="flex items-center gap-2">
                <TextInput
                    v-model="row.value"
                    type="text"
                    class="block w-full"
                    :placeholder="`Value ${index + 1}`"
                    required
                />
                <button
                    type="button"
                    class="rounded-md border border-gray-300 px-2 py-1 text-sm disabled:opacity-40 dark:border-gray-700"
                    title="Move up"
                    :disabled="index === 0"
                    @click="move(index, -1)"
                >
                    ↑
                </button>
                <button
                    type="button"
                    class="rounded-md border border-gray-300 px-2 py-1 text-sm disabled:opacity-40 dark:border-gray-700"
                    title="Move down"
                    :disabled="index === values.length - 1"
                    @click="move(index, 1)"
                >
                    ↓
                </button>
                <button
                    type="button"
                    class="rounded-md border border-gray-300 px-2 py-1 text-sm text-red-600 dark:border-gray-700"
                    title="Remove"
                    @click="remove(index)"
                >
                    ✕
                </button>
            </div>
            <InputError class="mt-1" :message="errors[`values.${index}.value`]" />
        </div>

        <button
            type="button"
            class="rounded-md border border-gray-300 px-4 py-1.5 text-sm transition hover:bg-gray-50 active:scale-95 dark:border-gray-700 dark:hover:bg-gray-800"
            @click="add"
        >
            + Add value
        </button>

        <InputError class="mt-1" :message="errors.values" />
    </div>
</template>
