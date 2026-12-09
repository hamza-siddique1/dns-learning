<script setup>
import { stay } from '@/netlab';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    instanceId: { type: Number, required: true },
    domain: { type: Object, required: true },
    record: { type: Object, default: null },
});

const types = ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS'];
const form = useForm({
    name: props.record?.name ?? '',
    type: props.record?.type ?? 'A',
    value: props.record?.value ?? '',
    ttl: props.record?.ttl ?? 3600,
    priority: props.record?.priority ?? 10,
});
const uid = props.record?.id ?? `new-${props.domain.id}`;
const params = [props.instanceId, props.domain.id];

const save = () =>
    props.record
        ? form.put(route('instances.records.update', [...params, props.record.id]), stay)
        : form.post(route('instances.records.store', params), { ...stay, onSuccess: () => form.reset() });

const remove = () => router.delete(route('instances.records.destroy', [...params, props.record.id]), stay);
</script>

<template>
    <form class="grid grid-cols-2 items-start gap-2 md:grid-cols-12" :aria-label="record ? `${record.type} record ${record.name}` : 'New record'" @submit.prevent="save">
        <div class="md:col-span-2">
            <label class="label md:sr-only" :for="`name-${uid}`">Name</label>
            <input :id="`name-${uid}`" v-model="form.name" class="field font-mono" placeholder="@ or www" />
        </div>
        <div class="md:col-span-2">
            <label class="label md:sr-only" :for="`type-${uid}`">Type</label>
            <select :id="`type-${uid}`" v-model="form.type" class="field">
                <option v-for="type in types" :key="type">{{ type }}</option>
            </select>
        </div>
        <div class="col-span-2 flex gap-2" :class="form.type === 'MX' ? 'md:col-span-4' : 'md:col-span-4'">
            <div v-if="form.type === 'MX'" class="w-20 shrink-0">
                <label class="label md:sr-only" :for="`prio-${uid}`">Priority</label>
                <input :id="`prio-${uid}`" v-model="form.priority" type="number" min="0" class="field" />
            </div>
            <div class="grow">
                <label class="label md:sr-only" :for="`value-${uid}`">Value</label>
                <input :id="`value-${uid}`" v-model="form.value" class="field font-mono" placeholder="Value" />
            </div>
        </div>
        <div class="md:col-span-2">
            <label class="label md:sr-only" :for="`ttl-${uid}`">TTL (seconds)</label>
            <input :id="`ttl-${uid}`" v-model="form.ttl" type="number" min="60" max="86400" class="field" />
        </div>
        <div class="flex items-end gap-2 md:col-span-2">
            <button type="submit" :class="record ? 'btn-secondary' : 'btn-primary'" :disabled="form.processing || (record && !form.isDirty)">
                {{ record ? 'Save' : 'Add' }}
            </button>
            <button v-if="record" type="button" class="btn-danger" :aria-label="`Delete ${record.type} record ${record.name}`" @click="remove">Delete</button>
        </div>
        <p v-for="(message, key) in form.errors" :key="key" class="error col-span-2 md:col-span-12">{{ message }}</p>
    </form>
</template>
