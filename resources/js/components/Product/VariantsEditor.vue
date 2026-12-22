<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import InputError from '@/components/InputError.vue';
import { Attribute, Product, ProductVariant } from '@/types';

const props = defineProps<{
    productId: number;
    productSlug: string;
    productPrice: number | string | null;
    variants: ProductVariant[];
    attributes: Attribute[];
}>();

type VariantRow = {
    id: number | null;
    sku: string;
    price: number | string | null;
    stock: number;
    is_active: boolean;
    image: File | null;
    current_image: string | null;
    attribute_value_ids: number[];
};

const toRow = (variant: ProductVariant): VariantRow => ({
    id: variant.id,
    sku: variant.sku,
    price: variant.price,
    stock: variant.stock,
    is_active: Boolean(variant.is_active),
    image: null,
    current_image: variant.image,
    attribute_value_ids: (variant.attribute_values ?? []).map((v) => v.id),
});

// Value id -> value name, e.g. 12 -> "M" (used to build SKUs).
const valueNames = computed(() =>
    Object.fromEntries(props.attributes.flatMap((a) => (a.values ?? []).map((v) => [v.id, v.value]))),
);

// Ids of the values this product comes in, starting with the ones the saved variants use.
const selected = ref<number[]>([
    ...new Set(props.variants.flatMap((v) => (v.attribute_values ?? []).map((value) => value.id))),
]);

const toggle = (valueId: number) => {
    selected.value = selected.value.includes(valueId)
        ? selected.value.filter((id) => id !== valueId)
        : [...selected.value, valueId];
};

const form = useForm<{ variants: VariantRow[] }>({
    variants: props.variants.map(toRow),
});

/** Errors are keyed by dotted paths such as `variants.0.sku`. */
const errors = computed(() => form.errors as Record<string, string | undefined>);

const comboKey = (ids: number[]) => [...ids].sort((a, b) => a - b).join('-');

/** The value of an attribute this row has, or '' if none. */
const valueOf = (row: VariantRow, attribute: Attribute) =>
    attribute.values?.find((v) => row.attribute_value_ids.includes(v.id))?.id ?? '';

/** Set (or clear) the row's value for one attribute. */
const setValue = (row: VariantRow, attribute: Attribute, valueId: string) => {
    const ofAttribute = (attribute.values ?? []).map((v) => v.id);
    const others = row.attribute_value_ids.filter((id) => !ofAttribute.includes(id));

    row.attribute_value_ids = valueId ? [...others, Number(valueId)] : others;
};

const addRow = () => {
    form.variants.push({
        id: null,
        sku: '',
        price: null,
        stock: 0,
        is_active: true,
        image: null,
        current_image: null,
        attribute_value_ids: [],
    });
};

const removeRow = (index: number) => {
    form.variants.splice(index, 1);
};

/**
 * Rebuild the rows as every combination of the selected values, e.g. [S, M] x [Red] -> S/Red, M/Red.
 * Rows for combinations that already exist keep their SKU, price and stock.
 * With nothing selected this gives a single "Default" row.
 */
const generate = () => {
    const perAttribute = props.attributes
        .map((attribute) => (attribute.values ?? []).map((v) => v.id).filter((id) => selected.value.includes(id)))
        .filter((ids) => ids.length > 0);

    const combinations = perAttribute.reduce<number[][]>(
        (acc, ids) => acc.flatMap((combo) => ids.map((id) => [...combo, id])),
        [[]],
    );

    const existing = new Map(form.variants.map((row) => [comboKey(row.attribute_value_ids), row]));

    form.variants = combinations.map(
        (ids) =>
            existing.get(comboKey(ids)) ?? {
                id: null,
                sku: [props.productSlug, ...ids.map((id) => valueNames.value[id])].join('-').toUpperCase(),
                price: null,
                stock: 0,
                is_active: true,
                image: null,
                current_image: null,
                attribute_value_ids: ids,
            },
    );
};

const save = () => {
    form.transform((data) => ({ ...data, _method: 'put' })).post(route('admin.products.variants.sync', props.productId), {
        preserveScroll: true,
        onSuccess: (page) => {
            // Reload rows from the server so newly created variants get their ids.
            form.variants = ((page.props.product as Product).variants ?? []).map(toRow);
        },
    });
};
</script>

<template>
    <div class="space-y-6">
        <div>
            <h3 class="text-lg font-semibold">Options</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Pick the values this product comes in, then generate the variants. Manage the list of attributes in
                <Link :href="route('admin.attributes.index')" class="underline">Attributes</Link>.
            </p>

            <div v-if="attributes.length === 0" class="mt-3 text-sm text-gray-500">
                No attributes yet.
                <Link :href="route('admin.attributes.create')" class="underline">Create one</Link>
                (e.g. Size or Color) to add options.
            </div>

            <div class="mt-3 space-y-3">
                <div v-for="attribute in attributes" :key="attribute.id">
                    <div class="mb-1 text-sm font-medium">{{ attribute.name }}</div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="value in attribute.values"
                            :key="value.id"
                            type="button"
                            class="rounded-md border px-3 py-1 text-sm transition"
                            :class="
                                selected.includes(value.id)
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-300 hover:border-indigo-500 dark:border-gray-700'
                            "
                            :aria-pressed="selected.includes(value.id)"
                            @click="toggle(value.id)"
                        >
                            {{ value.value }}
                        </button>
                    </div>
                </div>
            </div>

            <button
                type="button"
                class="mt-4 rounded-md border border-gray-300 px-4 py-1.5 text-sm transition hover:bg-gray-50 active:scale-95 dark:border-gray-700 dark:hover:bg-gray-800"
                @click="generate"
            >
                Generate variants
            </button>
        </div>

        <form @submit.prevent="save">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left dark:border-gray-700">
                            <th class="py-2 pr-3 font-medium">Variant</th>
                            <th class="py-2 pr-3 font-medium">SKU *</th>
                            <th class="py-2 pr-3 font-medium">Price</th>
                            <th class="py-2 pr-3 font-medium">Stock *</th>
                            <th class="py-2 pr-3 font-medium">Active</th>
                            <th class="py-2 pr-3 font-medium">Image</th>
                            <th class="py-2 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(row, index) in form.variants"
                            :key="row.id ?? `new-${index}`"
                            class="border-b border-gray-100 align-top dark:border-gray-700"
                        >
                            <td class="py-2 pr-3">
                                <div class="flex flex-col gap-1">
                                    <select
                                        v-for="attribute in attributes"
                                        :key="attribute.id"
                                        :value="valueOf(row, attribute)"
                                        class="rounded-md border border-gray-300 px-2 py-1 dark:border-gray-700 dark:bg-gray-900"
                                        @change="setValue(row, attribute, ($event.target as HTMLSelectElement).value)"
                                    >
                                        <option value="">{{ attribute.name }}: —</option>
                                        <option v-for="value in attribute.values" :key="value.id" :value="value.id">
                                            {{ attribute.name }}: {{ value.value }}
                                        </option>
                                    </select>
                                    <span v-if="attributes.length === 0">Default</span>
                                    <span v-if="!row.id" class="w-fit rounded bg-green-100 px-1.5 text-xs text-green-800">new</span>
                                </div>
                                <InputError :message="errors[`variants.${index}.attribute_value_ids`]" />
                            </td>
                            <td class="py-2 pr-3">
                                <input
                                    v-model="row.sku"
                                    type="text"
                                    required
                                    maxlength="64"
                                    class="w-44 rounded-md border border-gray-300 px-2 py-1 dark:border-gray-700 dark:bg-gray-900"
                                />
                                <InputError :message="errors[`variants.${index}.sku`]" />
                            </td>
                            <td class="py-2 pr-3">
                                <input
                                    v-model="row.price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    :placeholder="productPrice ? `${productPrice} (base)` : 'base price'"
                                    class="w-32 rounded-md border border-gray-300 px-2 py-1 dark:border-gray-700 dark:bg-gray-900"
                                />
                                <InputError :message="errors[`variants.${index}.price`]" />
                            </td>
                            <td class="py-2 pr-3">
                                <input
                                    v-model.number="row.stock"
                                    type="number"
                                    step="1"
                                    min="0"
                                    required
                                    class="w-24 rounded-md border border-gray-300 px-2 py-1 dark:border-gray-700 dark:bg-gray-900"
                                />
                                <InputError :message="errors[`variants.${index}.stock`]" />
                            </td>
                            <td class="py-2 pr-3">
                                <input v-model="row.is_active" type="checkbox" class="rounded border-gray-300" />
                            </td>
                            <td class="py-2 pr-3">
                                <div class="flex items-center gap-2">
                                    <img
                                        v-if="row.current_image"
                                        :src="`/storage/${row.current_image}`"
                                        alt=""
                                        class="h-10 w-10 rounded object-cover"
                                    />
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="w-48 text-xs"
                                        @change="row.image = ($event.target as HTMLInputElement).files?.[0] ?? null"
                                    />
                                </div>
                                <InputError :message="errors[`variants.${index}.image`]" />
                            </td>
                            <td class="py-2">
                                <button
                                    type="button"
                                    class="rounded-md border border-gray-300 px-2 py-1 text-red-600 dark:border-gray-700"
                                    title="Remove variant"
                                    @click="removeRow(index)"
                                >
                                    ✕
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <button
                type="button"
                class="mt-3 rounded-md border border-gray-300 px-4 py-1.5 text-sm transition hover:bg-gray-50 active:scale-95 dark:border-gray-700 dark:hover:bg-gray-800"
                @click="addRow"
            >
                + Add variant
            </button>

            <InputError class="mt-2" :message="form.errors.variants" />

            <div class="mt-4 flex items-center gap-3">
                <button
                    type="submit"
                    class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                    :disabled="form.processing"
                >
                    Save variants
                </button>
                <span v-if="form.recentlySuccessful" class="text-sm text-green-700">Saved.</span>
            </div>
        </form>
    </div>
</template>
