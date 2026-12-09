<script setup>
import DnsPanel from '@/Components/NetLab/DnsPanel.vue';
import Pipeline from '@/Components/NetLab/Pipeline.vue';
import RegistrarPanel from '@/Components/NetLab/RegistrarPanel.vue';
import ServerPanel from '@/Components/NetLab/ServerPanel.vue';
import Terminal from '@/Components/NetLab/Terminal.vue';
import WebPanel from '@/Components/NetLab/WebPanel.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatTime, stay } from '@/netlab';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    lab: { type: Object, required: true },
    instance: { type: Object, required: true },
    state: { type: Object, required: true },
    report: { type: Object, default: null },
    completed: Boolean,
    history: { type: Array, required: true },
    commands: { type: Array, required: true },
    readOnly: Boolean,
    owner: { type: Object, required: true },
});

const tabs = { brief: 'Brief', panels: 'Control panels', diagnosis: 'Diagnosis', terminal: 'Terminal' };
const panels = { registrar: 'Registrar', dns: 'DNS zone', server: 'Server', web: 'Web' };
const tab = ref(props.readOnly && props.report ? 'diagnosis' : 'brief');
const panel = ref('registrar');

const visit = useForm({ url: props.report?.url ?? props.lab.required_urls[0] });
const send = () =>
    visit.post(route('instances.visit', props.instance.id), { ...stay, onSuccess: () => (tab.value = 'diagnosis') });
const visitUrl = (url) => {
    visit.url = url;
    send();
};
const advance = (seconds) => router.post(route('instances.clock', props.instance.id), { seconds }, stay);
const reset = () => {
    if (confirm('Reset this lab? All your changes to the simulated infrastructure will be undone.')) {
        router.post(route('instances.reset', props.instance.id), {}, { preserveScroll: true, preserveState: false });
    }
};
</script>

<template>
    <Head :title="lab.title" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link v-if="!readOnly" :href="route('labs.index')" class="text-sm text-indigo-800 underline">← All labs</Link>
                    <Link v-else :href="route('instructor.student', owner.id)" class="text-sm text-indigo-800 underline">← {{ owner.name }}</Link>
                    <h1 class="text-xl font-semibold text-slate-900">{{ lab.title }}</h1>
                </div>
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Virtual clock">
                    <p class="mr-1 text-sm">
                        <span class="label !mb-0">Lab clock</span>
                        <span class="font-mono font-semibold">{{ formatTime(instance.virtual_time) }}</span>
                        <span class="text-slate-600"> (+{{ instance.elapsed }})</span>
                    </p>
                    <template v-if="!readOnly">
                        <button type="button" class="btn-secondary" @click="advance(3600)">⏩ +1 hour</button>
                        <button type="button" class="btn-secondary" @click="advance(86400)">⏩ +1 day</button>
                        <button type="button" class="btn-danger" @click="reset">↺ Reset lab</button>
                    </template>
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-7xl space-y-4 p-4 sm:p-6 lg:p-8">
            <p v-if="readOnly" class="rounded-md border border-indigo-300 bg-indigo-50 px-3 py-2 text-sm text-indigo-950">
                Read-only view of {{ owner.name }}'s lab.
            </p>

            <div v-if="completed" role="status" class="rounded-lg border-2 border-emerald-700 bg-emerald-50 p-4">
                <h2 class="font-semibold text-emerald-900">✓ Lab completed (+{{ lab.xp }} XP)</h2>
                <h3 class="label mt-2">Why it works</h3>
                <p class="whitespace-pre-line text-sm text-emerald-950">{{ lab.explanation }}</p>
            </div>

            <form v-if="!readOnly" class="card flex flex-wrap items-start gap-2" @submit.prevent="send">
                <div class="min-w-0 grow basis-64">
                    <label for="visit-url" class="sr-only">Address to visit</label>
                    <input id="visit-url" v-model="visit.url" class="field font-mono" spellcheck="false" />
                    <p v-if="visit.errors.url" class="error">{{ visit.errors.url }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button v-for="url in lab.required_urls" :key="url" type="button" class="rounded border border-slate-300 px-2 py-0.5 font-mono text-xs text-slate-700 hover:bg-slate-100" @click="visitUrl(url)">{{ url }}</button>
                    </div>
                </div>
                <button type="submit" class="btn-primary" :disabled="visit.processing">▶ Visit site</button>
            </form>

            <div class="flex gap-1 overflow-x-auto border-b border-slate-300" role="tablist">
                <button
                    v-for="(label, key) in tabs"
                    :key="key"
                    type="button"
                    role="tab"
                    :aria-selected="tab === key"
                    class="whitespace-nowrap border-b-4 px-3 py-2 text-sm font-semibold"
                    :class="tab === key ? 'border-indigo-700 text-indigo-800' : 'border-transparent text-slate-600 hover:text-slate-900'"
                    @click="tab = key"
                >
                    {{ label }}
                </button>
            </div>

            <div v-show="tab === 'brief'" class="card space-y-3">
                <div>
                    <h2 class="label">Story</h2>
                    <p class="text-slate-800">{{ lab.story }}</p>
                </div>
                <div>
                    <h2 class="label">Your goal</h2>
                    <p class="whitespace-pre-line text-slate-800">{{ lab.goal }}</p>
                </div>
                <div>
                    <h2 class="label">These addresses must load</h2>
                    <ul class="list-inside list-disc font-mono text-sm">
                        <li v-for="url in lab.required_urls" :key="url">{{ url }}</li>
                    </ul>
                </div>
            </div>

            <fieldset v-show="tab === 'panels'" :disabled="readOnly" class="min-w-0 space-y-4">
                <div class="flex flex-wrap gap-2">
                    <button v-for="(label, key) in panels" :key="key" type="button" :class="panel === key ? 'btn-primary' : 'btn-secondary'" :aria-pressed="panel === key" @click="panel = key">{{ label }}</button>
                </div>
                <div v-show="panel === 'registrar'" class="space-y-4">
                    <RegistrarPanel v-for="domain in state.domains" :key="JSON.stringify([domain.registered, domain.expires_at, domain.nameservers, domain.propagation_remaining])" :domain="domain" :instance="instance" />
                </div>
                <div v-show="panel === 'dns'" class="space-y-4">
                    <DnsPanel v-for="domain in state.domains" :key="domain.id" :domain="domain" :instance-id="instance.id" />
                </div>
                <div v-show="panel === 'server'" class="space-y-4">
                    <ServerPanel v-for="server in state.servers" :key="JSON.stringify([server.id, server.ipv4, server.ipv6])" :server="server" :instance-id="instance.id" />
                </div>
                <div v-show="panel === 'web'" class="space-y-4">
                    <WebPanel v-for="server in state.servers" :key="server.id" :server="server" :instance="instance" />
                </div>
            </fieldset>

            <div v-show="tab === 'diagnosis'">
                <Pipeline v-if="report" :report="report" :instance-id="instance.id" :read-only="readOnly" />
                <p v-else class="card text-sm text-slate-700">No request yet. Click “Visit site” to send one through the pipeline.</p>
            </div>

            <div v-if="tab === 'terminal'">
                <Terminal :history="history" :commands="commands" :instance-id="instance.id" :read-only="readOnly" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
