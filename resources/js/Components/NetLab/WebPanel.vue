<script setup>
import VirtualHostForm from '@/Components/NetLab/VirtualHostForm.vue';
import { formatDate, stay } from '@/netlab';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    server: { type: Object, required: true },
    instance: { type: Object, required: true },
});

const params = [props.instance.id, props.server.id];
const adding = ref(false);
const cert = useForm({ common_name: '', sans: '', issuer: 'lets_encrypt', valid_days: 90, virtual_host_id: null });

const issue = () => cert.post(route('instances.certificates.store', params), { ...stay, onSuccess: () => cert.reset() });
const remove = (id) => router.delete(route('instances.certificates.destroy', [...params, id]), stay);
const issuer = (value) => (value === 'self_signed' ? 'Self-signed' : "Let's Encrypt");
</script>

<template>
    <section class="card space-y-5">
        <h3 class="text-lg font-semibold">{{ server.name }} <span class="font-mono text-sm font-normal text-slate-600">{{ server.ipv4 }}</span></h3>

        <div class="space-y-3">
            <h4 class="label">Virtual hosts</h4>
            <VirtualHostForm v-for="vhost in server.virtual_hosts" :key="JSON.stringify([vhost, server.certificates.map((c) => c.id)])" :instance-id="instance.id" :server="server" :vhost="vhost" />
            <p v-if="!server.virtual_hosts.length" class="text-sm text-slate-600">No virtual hosts configured.</p>
            <VirtualHostForm v-if="adding" :key="server.certificates.length" :instance-id="instance.id" :server="server" @saved="adding = false" />
            <button type="button" class="btn-secondary" @click="adding = !adding">{{ adding ? 'Cancel' : '+ New virtual host' }}</button>
        </div>

        <div>
            <h4 class="label">Certificates</h4>
            <ul class="divide-y divide-slate-100">
                <li v-for="item in server.certificates" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <div>
                        <p class="font-mono font-semibold">#{{ item.id }} {{ item.common_name }}</p>
                        <p class="text-slate-600">Names: {{ item.sans.join(', ') }} · {{ issuer(item.issuer) }}</p>
                        <p :class="item.expires_at <= instance.virtual_time ? 'font-semibold text-red-800' : 'text-slate-600'">
                            {{ item.expires_at <= instance.virtual_time ? '✕ Expired' : 'Expires' }} {{ formatDate(item.expires_at) }}
                        </p>
                    </div>
                    <button type="button" class="btn-danger" :aria-label="`Delete certificate ${item.id}`" @click="remove(item.id)">Delete</button>
                </li>
                <li v-if="!server.certificates.length" class="py-2 text-sm text-slate-600">No certificates.</li>
            </ul>
        </div>

        <form class="grid gap-3 rounded-md bg-slate-50 p-3 sm:grid-cols-2" @submit.prevent="issue">
            <h4 class="label sm:col-span-2">Issue a certificate</h4>
            <div>
                <label class="label" :for="`cn-${server.id}`">Common name</label>
                <input :id="`cn-${server.id}`" v-model="cert.common_name" class="field font-mono" placeholder="example.test" />
            </div>
            <div>
                <label class="label" :for="`sans-${server.id}`">Alternative names (space separated)</label>
                <input :id="`sans-${server.id}`" v-model="cert.sans" class="field font-mono" placeholder="example.test www.example.test" />
            </div>
            <div>
                <label class="label" :for="`issuer-${server.id}`">Issuer</label>
                <select :id="`issuer-${server.id}`" v-model="cert.issuer" class="field">
                    <option value="lets_encrypt">Let's Encrypt (trusted)</option>
                    <option value="self_signed">Self-signed</option>
                </select>
            </div>
            <div>
                <label class="label" :for="`days-${server.id}`">Valid for (days, negative = expired)</label>
                <input :id="`days-${server.id}`" v-model="cert.valid_days" type="number" min="-30" max="397" class="field" />
            </div>
            <div class="sm:col-span-2">
                <label class="label" :for="`attach-${server.id}`">Assign to virtual host</label>
                <select :id="`attach-${server.id}`" v-model="cert.virtual_host_id" class="field">
                    <option :value="null">Do not assign yet</option>
                    <option v-for="vhost in server.virtual_hosts" :key="vhost.id" :value="vhost.id">{{ vhost.server_name }} ({{ vhost.web_server }})</option>
                </select>
            </div>
            <p v-for="(message, key) in cert.errors" :key="key" class="error sm:col-span-2">{{ message }}</p>
            <div><button type="submit" class="btn-primary" :disabled="cert.processing">Issue certificate</button></div>
        </form>
    </section>
</template>
