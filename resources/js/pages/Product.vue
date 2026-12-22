<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import { CartForm, Product, ProductOption, StoreVariant } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    product: Product;
    variants: StoreVariant[];
    options: ProductOption[];
    selectedVariantId: number | null;
}>();

// Preselect the variant from ?variant=ID (cart links), otherwise the first one.
const initialVariant =
    props.variants.find((v) => v.id === props.selectedVariantId) ??
    props.variants[0];

// Selected value per option, e.g. { [sizeId]: mId, [colorId]: redId }
const selection = ref<Record<number, number | undefined>>(
    Object.fromEntries(
        props.options.map((option) => [
            option.id,
            option.values.find((v) =>
                initialVariant?.attribute_value_ids.includes(v.id),
            )?.id,
        ]),
    ),
);

// The variant that has all selected values, or null if that combination doesn't exist.
const selectedVariant = computed<StoreVariant | null>(
    () =>
        props.variants.find((variant) =>
            props.options.every((option) =>
                variant.attribute_value_ids.includes(selection.value[option.id]!),
            ),
        ) ?? null,
);

const displayPrice = computed(() =>
    Number(selectedVariant.value?.price ?? props.product.price ?? 0).toFixed(2),
);
const displayImage = computed(
    () => selectedVariant.value?.image ?? props.product.image,
);
const inStock = computed(() => (selectedVariant.value?.stock ?? 0) > 0);

const form = useForm<CartForm>({
    variant_id: null,
});

const addToCart = () => {
    if (!selectedVariant.value || !inStock.value) {
        return;
    }

    form.variant_id = selectedVariant.value.id;
    form.post(route('cart.add'), {
        preserveScroll: true,
        preserveState: true,
    });
};
</script>

<template>
    <Head :title="product.title" />

    <GuestLayout>
        <div class="bg-white">
            <div class="pt-16 sm:pb-24">
                <div
                    class="mx-auto mt-8 max-w-2xl px-4 sm:px-6 lg:max-w-7xl lg:px-8"
                >
                    <div
                        class="lg:grid lg:auto-rows-min lg:grid-cols-12 lg:gap-x-8"
                    >
                        <div class="lg:col-span-5 lg:col-start-8 space-y-4">
                            <div v-if="product.category_id" class="flex items-center justify-between border-b pb-2">
                                <span class="text-gray-600 text-sm font-medium uppercase tracking-wide">Category</span>
                                <span class="text-gray-900 text-sm font-semibold">{{ product.category.title }}</span>
                            </div>
                            <div class="flex items-center justify-between border-b pb-2">
                                <span class="text-gray-600 text-sm font-medium uppercase tracking-wide">Title</span>
                                <span class="text-gray-900 text-sm font-semibold">{{ product.title }}</span>
                            </div>

                            <div class="flex items-center justify-between border-b pb-2">
                                <h1 class="text-lg font-semibold text-gray-900 truncate">
                                    Price
                                </h1>
                                <span class="text-lg font-bold text-cyan-600">
                                    {{ displayPrice }} lv.
                                </span>
                            </div>

                            <fieldset
                                v-for="option in options"
                                :key="option.id"
                                class="border-b pb-2"
                            >
                                <legend class="mb-2 text-sm font-medium uppercase tracking-wide text-gray-600 pb-2">
                                    {{ option.name }}
                                </legend>

                                <div class="flex flex-wrap gap-2">
                                    <button
                                        v-for="value in option.values"
                                        :key="value.id"
                                        type="button"
                                        :aria-pressed="selection[option.id] === value.id"
                                        class="min-w-12 rounded-md border px-3 py-1.5 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-cyan-500"
                                        :class="
                                            selection[option.id] === value.id
                                                ? 'border-cyan-600 bg-cyan-600 text-white'
                                                : 'border-gray-300 bg-white text-gray-900 hover:border-cyan-600'
                                        "
                                        @click="selection[option.id] = value.id"
                                    >
                                        {{ value.value }}
                                    </button>
                                </div>
                            </fieldset>

                            <div class="flex items-center justify-between border-b pb-2">
                                <span class="text-gray-600 text-sm font-medium uppercase tracking-wide">Availability</span>
                                <span
                                    class="text-sm font-semibold"
                                    :class="inStock ? 'text-green-700' : 'text-red-600'"
                                >
                                    <template v-if="!selectedVariant">Unavailable</template>
                                    <template v-else-if="!inStock">Out of stock</template>
                                    <template v-else-if="selectedVariant.stock <= 5">
                                        Only {{ selectedVariant.stock }} left
                                    </template>
                                    <template v-else>In stock</template>
                                </span>
                            </div>
                        </div>
                        <!-- Image gallery -->
                        <div
                            class="mt-8 lg:col-span-7 lg:col-start-1 lg:row-span-3 lg:row-start-1 lg:mt-0"
                        >
                            <h2 class="sr-only">Images</h2>

                            <div
                                class="grid grid-cols-1 lg:grid-cols-2 lg:grid-rows-3 lg:gap-8"
                            >
                                <img
                                    :src="`/storage/${displayImage}`"
                                    :alt="product.title"
                                    class="rounded-lg lg:col-span-2 lg:row-span-2"
                                />
                            </div>
                        </div>

                        <div class="mt-8 lg:col-span-5">
                            <button
                                class="mt-8 flex w-full items-center justify-center rounded-md border border-transparent bg-cyan-500 px-8 py-3 text-base font-medium text-white hover:bg-cyan-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-300"
                                :disabled="!selectedVariant || !inStock || form.processing"
                                @click="addToCart"
                            >
                                {{ selectedVariant && !inStock ? 'Out of stock' : 'Add to cart' }}
                            </button>

                            <InputError
                                class="mt-2"
                                :message="form.errors.variant_id"
                            />

                            <!-- Product details -->
                            <div class="mt-10">
                                <h2 class="text-sm font-medium text-gray-900">
                                    Description
                                </h2>

                                <div
                                    class="prose prose-sm mt-4 text-gray-500"
                                    v-html="product.description"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>
