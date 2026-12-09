<script setup>
import { formatDate, formatDuration, stay } from '@/netlab';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    domain: { type: Object, required: true },
    instance: { type: Object, required: true },
});

const params = [props.instance.id, props.domain.id];
const form = useForm({
    nameservers: props.domain.nameservers.join('\n'),
    expires_on: formatDate(props.domain.expires_at),
});

const save = () => form.patch(route('instances.domains.update', params), stay);
const renew = () => router.post(route('instances.domains.renew', params), {}, stay);
const setRegistered = (registered) => router.patch(route('instances.domains.update', params), { registered }, stay);
const errorFor = (prefix) => Object.entries(form.errors).find(([key]) => key.startsWith(prefix))?.[1];
</script>

<template>
    <section class="card space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-mono text-lg font-semibold">{{ domain.name }}</h3>
            <p class="text-sm font-semibold">
                <span v-if="!domain.registered" class="text-red-800">✕ Not registered</span>
                <span v-else-if="domain.expires_at <= instance.virtual_time" class="text-red-800">✕ Expired</span>
                <span v-else class="text-emerald-800">✓ Registered until {{ formatDate(domain.expires_at) }}</span>
            </p>
        </div>

        <p v-if="domain.propagation_remaining" class="rounded-md border border-amber-600 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            ! Nameserver change propagating: {{ formatDuration(domain.propagation_remaining) }} left.
        </p>

        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <div>
                <label class="label" :for="`ns-${domain.id}`">Nameservers (one per line)</label>
                <textarea :id="`ns-${domain.id}`" v-model="form.nameservers" rows="3" class="field font-mono"></textarea>
                <p v-if="errorFor('nameservers')" class="error">{{ errorFor('nameservers') }}</p>
            </div>
            <div>
                <label class="label" :for="`expiry-${domain.id}`">Expiry date</label>
                <input :id="`expiry-${domain.id}`" v-model="form.expires_on" type="date" class="field" />
                <p v-if="form.errors.expires_on" class="error">{{ form.errors.expires_on }}</p>
                <p class="mt-3 text-sm text-slate-600">
                    Your DNS provider is <strong>{{ domain.dns_provider }}</strong>. Its nameservers are
                    <span class="font-mono">{{ domain.provider_nameservers.join(', ') }}</span>.
                </p>
            </div>
            <div class="flex flex-wrap gap-2 sm:col-span-2">
                <button type="submit" class="btn-primary" :disabled="form.processing">Save registrar settings</button>
                <button type="button" class="btn-secondary" @click="renew">Renew 1 year</button>
                <button v-if="domain.registered" type="button" class="btn-danger" @click="setRegistered(false)">Release domain</button>
                <button v-else type="button" class="btn-secondary" @click="setRegistered(true)">Register domain</button>
            </div>
        </form>
    </section>
</template>
