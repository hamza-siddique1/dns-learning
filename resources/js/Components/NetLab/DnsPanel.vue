<script setup>
import DnsRecordForm from '@/Components/NetLab/DnsRecordForm.vue';
import { stay } from '@/netlab';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    domain: { type: Object, required: true },
    instanceId: { type: Number, required: true },
});

const createZone = () => router.post(route('instances.domains.zone', [props.instanceId, props.domain.id]), {}, stay);
</script>

<template>
    <section class="card space-y-3">
        <h3 class="text-lg font-semibold">DNS zone <span class="font-mono">{{ domain.name }}</span> <span class="text-sm font-normal text-slate-600">at {{ domain.dns_provider }}</span></h3>

        <div v-if="!domain.has_zone" class="space-y-2">
            <p class="text-sm text-slate-700">✕ There is no zone for this domain yet.</p>
            <button type="button" class="btn-primary" @click="createZone">Create zone</button>
        </div>

        <template v-else>
            <div class="hidden grid-cols-12 gap-2 md:grid" aria-hidden="true">
                <span class="label col-span-2">Name</span>
                <span class="label col-span-2">Type</span>
                <span class="label col-span-4">Value</span>
                <span class="label col-span-2">TTL (s)</span>
            </div>
            <DnsRecordForm
                v-for="record in domain.records"
                :key="JSON.stringify(record)"
                :instance-id="instanceId"
                :domain="domain"
                :record="record"
                class="border-b border-slate-100 pb-3"
            />
            <p v-if="!domain.records.length" class="text-sm text-slate-600">The zone is empty.</p>
            <div class="rounded-md bg-slate-50 p-3">
                <h4 class="label">Add a record</h4>
                <DnsRecordForm :instance-id="instanceId" :domain="domain" />
            </div>
        </template>
    </section>
</template>
