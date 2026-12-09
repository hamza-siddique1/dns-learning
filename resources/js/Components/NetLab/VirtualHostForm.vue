<script setup>
import { stay } from '@/netlab';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    instanceId: { type: Number, required: true },
    server: { type: Object, required: true },
    vhost: { type: Object, default: null },
});
const emit = defineEmits(['saved']);

const form = useForm({
    web_server: props.vhost?.web_server ?? 'nginx',
    server_name: props.vhost?.server_name ?? '',
    aliases: props.vhost?.aliases.join(' ') ?? '',
    document_root: props.vhost?.document_root ?? '/var/www/site',
    app_state: props.vhost?.app_state ?? 'healthy',
    uses_php: props.vhost?.uses_php ?? false,
    is_default: props.vhost?.is_default ?? false,
    certificate_id: props.vhost?.certificate_id ?? null,
});
const uid = props.vhost?.id ?? `new-${props.server.id}`;
const params = [props.instanceId, props.server.id];
const conditions = {
    healthy: 'Healthy',
    forbidden: 'No readable index file (403)',
    not_found: 'Files missing (404)',
    server_error: 'Application crashes (500)',
};

const save = () =>
    props.vhost
        ? form.put(route('instances.vhosts.update', [...params, props.vhost.id]), stay)
        : form.post(route('instances.vhosts.store', params), { ...stay, onSuccess: () => emit('saved') });

const remove = () => router.delete(route('instances.vhosts.destroy', [...params, props.vhost.id]), stay);
</script>

<template>
    <form class="grid gap-3 rounded-md border border-slate-200 p-3 sm:grid-cols-2" @submit.prevent="save">
        <div>
            <label class="label" :for="`sn-${uid}`">Server name</label>
            <input :id="`sn-${uid}`" v-model="form.server_name" class="field font-mono" />
        </div>
        <div>
            <label class="label" :for="`al-${uid}`">Aliases (space separated)</label>
            <input :id="`al-${uid}`" v-model="form.aliases" class="field font-mono" />
        </div>
        <div>
            <label class="label" :for="`ws-${uid}`">Web server</label>
            <select :id="`ws-${uid}`" v-model="form.web_server" class="field">
                <option value="nginx">nginx</option>
                <option value="apache">apache</option>
            </select>
        </div>
        <div>
            <label class="label" :for="`cert-${uid}`">Certificate</label>
            <select :id="`cert-${uid}`" v-model="form.certificate_id" class="field">
                <option :value="null">None</option>
                <option v-for="cert in server.certificates" :key="cert.id" :value="cert.id">#{{ cert.id }} {{ cert.common_name }}</option>
            </select>
        </div>
        <div>
            <label class="label" :for="`root-${uid}`">Document root</label>
            <input :id="`root-${uid}`" v-model="form.document_root" class="field font-mono" />
        </div>
        <div>
            <label class="label" :for="`state-${uid}`">Document root condition</label>
            <select :id="`state-${uid}`" v-model="form.app_state" class="field">
                <option v-for="(label, value) in conditions" :key="value" :value="value">{{ label }}</option>
            </select>
        </div>
        <div class="flex flex-wrap gap-4 text-sm sm:col-span-2">
            <label class="flex items-center gap-2"><input v-model="form.uses_php" type="checkbox" class="rounded border-slate-300" /> Needs PHP-FPM</label>
            <label class="flex items-center gap-2"><input v-model="form.is_default" type="checkbox" class="rounded border-slate-300" /> Default virtual host</label>
        </div>
        <p v-for="(message, key) in form.errors" :key="key" class="error sm:col-span-2">{{ message }}</p>
        <div class="flex gap-2 sm:col-span-2">
            <button type="submit" :class="vhost ? 'btn-secondary' : 'btn-primary'" :disabled="form.processing || (vhost && !form.isDirty)">
                {{ vhost ? 'Save virtual host' : 'Add virtual host' }}
            </button>
            <button v-if="vhost" type="button" class="btn-danger" @click="remove">Delete</button>
        </div>
    </form>
</template>
