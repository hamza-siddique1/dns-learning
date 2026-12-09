<script setup>
import { stay } from '@/netlab';
import { router } from '@inertiajs/vue3';
import { nextTick, onMounted, ref, watch } from 'vue';

const props = defineProps({
    history: { type: Array, required: true },
    commands: { type: Array, required: true },
    instanceId: { type: Number, required: true },
    readOnly: Boolean,
});

const command = ref('');
const busy = ref(false);
const error = ref('');
const screen = ref(null);
const input = ref(null);
let cursor = null;

const scrollDown = () => nextTick(() => screen.value && (screen.value.scrollTop = screen.value.scrollHeight));
onMounted(scrollDown);
watch(() => props.history.at(-1)?.id, scrollDown);

const run = () => {
    const line = command.value.trim();
    if (!line || busy.value) return;
    cursor = null;
    error.value = '';

    if (line === 'clear') {
        command.value = '';
        router.delete(route('instances.terminal.clear', props.instanceId), stay);
        return;
    }

    busy.value = true;
    router.post(route('instances.terminal', props.instanceId), { command: line }, {
        ...stay,
        onSuccess: () => (command.value = ''),
        onError: (errors) => (error.value = errors.command ?? 'The command could not be run.'),
        onFinish: () => {
            busy.value = false;
            nextTick(() => input.value?.focus());
        },
    });
};

const recall = (step) => {
    if (!props.history.length) return;
    const last = props.history.length;
    cursor = Math.min(last, Math.max(0, (cursor ?? last) + step));
    command.value = props.history[cursor]?.command ?? '';
};
</script>

<template>
    <div class="space-y-2">
        <div class="rounded-lg bg-slate-950 p-3 font-mono text-xs text-slate-100 sm:text-sm" @click="input?.focus()">
            <div ref="screen" class="h-96 overflow-auto" tabindex="0" role="log" aria-label="Terminal output">
                <p class="text-slate-400">Simulated terminal. Type “help” to list commands, “clear” to empty the screen.</p>
                <div v-for="entry in history" :key="entry.id" class="mt-3">
                    <p><span class="text-emerald-400">student@netlab:~$</span> {{ entry.command }}</p>
                    <pre class="whitespace-pre text-slate-200">{{ entry.output }}</pre>
                    <p v-if="entry.exit_code" class="text-amber-300">[exit {{ entry.exit_code }}]</p>
                </div>
            </div>
            <form v-if="!readOnly" class="mt-2 flex items-center gap-2 border-t border-slate-700 pt-2" @submit.prevent="run">
                <label for="terminal-input" class="shrink-0 text-emerald-400">$</label>
                <input
                    id="terminal-input"
                    ref="input"
                    v-model="command"
                    class="w-full border-0 bg-transparent p-0 font-mono text-sm text-white placeholder:text-slate-500 focus:ring-0"
                    placeholder="dig example.test"
                    maxlength="200"
                    autocomplete="off"
                    autocapitalize="off"
                    spellcheck="false"
                    @keydown.up.prevent="recall(-1)"
                    @keydown.down.prevent="recall(1)"
                />
                <button type="submit" class="btn border-slate-600 text-white hover:bg-slate-800" :disabled="busy">Run</button>
            </form>
        </div>
        <p v-if="error" class="error">{{ error }}</p>
        <ul class="flex flex-wrap gap-2 text-xs text-slate-600">
            <li v-for="usage in commands" :key="usage" class="rounded border border-slate-200 bg-white px-2 py-1 font-mono">{{ usage }}</li>
        </ul>
    </div>
</template>
