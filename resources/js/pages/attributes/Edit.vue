<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';

import ValuesInput, { ValueRow } from '@/components/Attribute/ValuesInput.vue';
import Creator from '@/components/Creator.vue';
import ChangeLogs from '@/components/HTML/ChangeLogs.vue';
import ResetSaveButtons from '@/components/HTML/ResetSaveButtons.vue';
import InputError from '@/components/InputError.vue';
import InputLabel from '@/components/InputLabel.vue';
import TextInput from '@/components/TextInput.vue';
import { DataTable } from '@/DataTable/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { Attribute, type BreadcrumbItem, ChangeLog } from '@/types';

const props = defineProps<{
    attribute: Attribute;
    changeLogs?: DataTable<ChangeLog>;
}>();

const form = useForm<{ name: string; values: ValueRow[] }>({
    name: props.attribute.name,
    values: (props.attribute.values ?? []).map((v) => ({ id: v.id, value: v.value })),
});

const save = () => {
    form.put(route('admin.attributes.update', props.attribute.id), {
        preserveScroll: true,
        onSuccess: () => {
            // Pick up ids of newly created values so the next save updates instead of re-creating.
            form.defaults({
                name: props.attribute.name,
                values: (props.attribute.values ?? []).map((v) => ({ id: v.id, value: v.value })),
            });
            form.reset();
        },
    });
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Attributes', href: '' },
    { title: 'Edit', href: '' },
];
</script>

<template>
    <Head :title="'Attributes'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="grid gap-4 lg:grid-cols-1 xl:grid-cols-2">
                            <form class="mt-6 space-y-6" @submit.prevent="save()">
                                <div>
                                    <InputLabel for="name" value="Name *" />
                                    <TextInput
                                        id="name"
                                        v-model="form.name"
                                        type="text"
                                        class="mt-1 block w-full"
                                        required
                                    />
                                    <InputError class="mt-2" :message="form.errors.name" />
                                </div>

                                <div>
                                    <InputLabel value="Values" />
                                    <ValuesInput
                                        v-model="form.values"
                                        :errors="form.errors"
                                        class="mt-1"
                                    />
                                </div>

                                <ResetSaveButtons
                                    :processing="form.processing"
                                    :recently-successful="form.recentlySuccessful"
                                    @reset="form.reset()"
                                />
                            </form>

                            <Creator :creator-name="attribute.creator?.name" />
                        </div>
                    </div>
                </div>

                <ChangeLogs
                    :change-logs-limited="attribute.change_logs_limited"
                    :change-logs="changeLogs"
                />
            </div>
        </div>
    </AppLayout>
</template>
