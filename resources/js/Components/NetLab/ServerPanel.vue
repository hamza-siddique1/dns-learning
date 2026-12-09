<script setup>
import { stay } from '@/netlab';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    server: { type: Object, required: true },
    instanceId: { type: Number, required: true },
});

const params = [props.instanceId, props.server.id];
const form = useForm({ ipv4: props.server.ipv4, ipv6: props.server.ipv6 ?? '' });
const rule = useForm({ port: '', action: 'allow' });

const save = () => form.patch(route('instances.servers.update', params), stay);
const set = (data) => router.patch(route('instances.servers.update', params), data, stay);
const install = (type) => router.post(route('instances.services.store', params), { type }, stay);
const toggle = (service) =>
    router.patch(route('instances.services.update', [...params, service.id]), { status: service.status === 'running' ? 'stopped' : 'running' }, stay);
const addRule = () => rule.post(route('instances.rules.store', params), { ...stay, onSuccess: () => rule.reset() });
const setRule = (port, action) => router.post(route('instances.rules.store', params), { port, action }, stay);
const removeRule = (id) => router.delete(route('instances.rules.destroy', [...params, id]), stay);

const missing = computed(() => ['nginx', 'apache', 'php-fpm'].filter((type) => !props.server.services.some((s) => s.type === type)));
const serviceError = computed(() => usePage().props.errors.status);
</script>

<template>
    <section class="card space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold">
                {{ server.name }}
                <span v-if="server.is_target" class="ml-1 rounded bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-900">Web server for this site</span>
            </h3>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold" :class="server.status === 'running' ? 'text-emerald-800' : 'text-red-800'">
                    {{ server.status === 'running' ? '✓ Running' : '✕ Stopped' }}
                </span>
                <button type="button" class="btn-secondary" @click="set({ status: server.status === 'running' ? 'stopped' : 'running' })">
                    {{ server.status === 'running' ? 'Stop server' : 'Start server' }}
                </button>
            </div>
        </div>

        <form class="grid items-start gap-3 sm:grid-cols-3" @submit.prevent="save">
            <div>
                <label class="label" :for="`ip4-${server.id}`">Public IPv4</label>
                <input :id="`ip4-${server.id}`" v-model="form.ipv4" class="field font-mono" />
                <p v-if="form.errors.ipv4" class="error">{{ form.errors.ipv4 }}</p>
            </div>
            <div>
                <label class="label" :for="`ip6-${server.id}`">IPv6 (optional)</label>
                <input :id="`ip6-${server.id}`" v-model="form.ipv6" class="field font-mono" />
                <p v-if="form.errors.ipv6" class="error">{{ form.errors.ipv6 }}</p>
            </div>
            <div class="sm:pt-5">
                <button type="submit" class="btn-secondary" :disabled="form.processing || !form.isDirty">Save addresses</button>
            </div>
        </form>

        <p class="flex flex-wrap items-center gap-2 text-sm">
            <span :class="server.network_reachable ? 'text-emerald-800' : 'text-red-800'" class="font-semibold">
                {{ server.network_reachable ? '✓ Network connected' : '✕ Network disconnected' }}
            </span>
            <button type="button" class="btn-secondary" @click="set({ network_reachable: !server.network_reachable })">
                {{ server.network_reachable ? 'Disconnect' : 'Reconnect' }}
            </button>
        </p>

        <div>
            <h4 class="label">Services</h4>
            <ul class="divide-y divide-slate-100">
                <li v-for="service in server.services" :key="service.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span class="font-mono text-sm">{{ service.type }} <span class="text-slate-500">{{ service.ports.length ? `ports ${service.ports.join(', ')}` : 'local socket' }}</span></span>
                    <span class="flex items-center gap-2">
                        <span class="text-sm font-semibold" :class="service.status === 'running' ? 'text-emerald-800' : 'text-red-800'">
                            {{ service.status === 'running' ? '✓ Running' : '✕ Stopped' }}
                        </span>
                        <button type="button" class="btn-secondary" @click="toggle(service)">{{ service.status === 'running' ? 'Stop' : 'Start' }} {{ service.type }}</button>
                    </span>
                </li>
                <li v-if="!server.services.length" class="py-2 text-sm text-slate-600">No services installed.</li>
            </ul>
            <p v-if="serviceError" class="error">{{ serviceError }}</p>
            <div v-if="missing.length" class="mt-2 flex flex-wrap gap-2">
                <button v-for="type in missing" :key="type" type="button" class="btn-secondary" @click="install(type)">+ Install {{ type }}</button>
            </div>
        </div>

        <div>
            <h4 class="label">Firewall (incoming, default: deny)</h4>
            <ul class="divide-y divide-slate-100">
                <li v-for="item in server.firewall" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span class="font-mono text-sm">{{ item.port }}/tcp</span>
                    <span class="flex items-center gap-2">
                        <span class="text-sm font-semibold" :class="item.action === 'allow' ? 'text-emerald-800' : 'text-red-800'">
                            {{ item.action === 'allow' ? '✓ Allow' : '✕ Deny' }}
                        </span>
                        <button type="button" class="btn-secondary" @click="setRule(item.port, item.action === 'allow' ? 'deny' : 'allow')">
                            {{ item.action === 'allow' ? 'Deny' : 'Allow' }} {{ item.port }}
                        </button>
                        <button type="button" class="btn-danger" :aria-label="`Remove rule for port ${item.port}`" @click="removeRule(item.id)">Remove</button>
                    </span>
                </li>
                <li v-if="!server.firewall.length" class="py-2 text-sm text-slate-600">No rules: every incoming port is blocked.</li>
            </ul>
            <form class="mt-2 flex flex-wrap items-end gap-2" @submit.prevent="addRule">
                <div class="w-28">
                    <label class="label" :for="`port-${server.id}`">Port</label>
                    <input :id="`port-${server.id}`" v-model="rule.port" type="number" min="1" max="65535" class="field" />
                </div>
                <div class="w-28">
                    <label class="label" :for="`action-${server.id}`">Action</label>
                    <select :id="`action-${server.id}`" v-model="rule.action" class="field">
                        <option value="allow">Allow</option>
                        <option value="deny">Deny</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary" :disabled="rule.processing">Save rule</button>
            </form>
            <p v-for="(message, key) in rule.errors" :key="key" class="error">{{ message }}</p>
        </div>
    </section>
</template>
