<script setup>
import StatusBadge from '@/Components/NetLab/StatusBadge.vue';
import { STATUS, formatTime, stay } from '@/netlab';
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    report: { type: Object, required: true },
    instanceId: { type: Number, required: true },
    readOnly: Boolean,
});

const defaultStage = () =>
    props.report.failed_stage ??
    props.report.stages.find((s) => s.status === 'warn')?.stage ??
    props.report.stages.at(-1).stage;

const selected = ref(defaultStage());

// A new run jumps to whatever is broken now.
watch(() => [props.report.url, props.report.state_version, props.report.virtual_time, props.report.failed_stage], () => (selected.value = defaultStage()));

const stage = computed(() => props.report.stages.find((s) => s.stage === selected.value));
const number = (key) => props.report.stages.findIndex((s) => s.stage === key) + 1;
const hintLabel = computed(() => ['Hint', 'Stronger hint', 'Show the answer'][stage.value.hints.length]);
const hintNames = ['Nudge', 'Stronger hint', 'Answer'];

const revealHint = () => router.post(route('instances.hints', props.instanceId), { stage: stage.value.stage }, stay);
</script>

<template>
    <div class="space-y-4">
        <div class="card">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="break-all font-mono text-sm font-semibold text-slate-900">{{ report.url }}</h2>
                <p class="text-xs text-slate-600">Run at {{ formatTime(report.virtual_time) }}</p>
            </div>

            <p v-if="report.stale" role="status" class="mt-2 rounded-md border border-amber-600 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                <strong>Out of date.</strong> You changed something since this run. Click “Visit site” again.
            </p>

            <p class="mt-2 text-sm font-semibold" :class="report.passed ? 'text-emerald-800' : 'text-red-800'">
                <template v-if="report.passed">✓ The request succeeded ({{ report.http_status }} OK).</template>
                <template v-else>✕ Broken at stage {{ number(report.failed_stage) }}: {{ report.stages[number(report.failed_stage) - 1].title }}</template>
            </p>

            <ol class="mt-4 flex flex-col gap-2 lg:grid lg:grid-cols-5" aria-label="Request pipeline">
                <li v-for="(item, i) in report.stages" :key="item.stage">
                    <button
                        type="button"
                        class="flex h-full w-full items-center gap-3 rounded-md border p-2 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 lg:flex-col lg:items-start lg:gap-2"
                        :class="[
                            selected === item.stage ? 'border-indigo-700 bg-indigo-50' : 'border-slate-200 hover:bg-slate-50',
                            report.failed_stage === item.stage && 'ring-4 ring-red-600',
                        ]"
                        :aria-current="selected === item.stage ? 'step' : undefined"
                        @click="selected = item.stage"
                    >
                        <span :class="STATUS[item.status].dot" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 text-base font-bold" aria-hidden="true">
                            {{ STATUS[item.status].icon }}
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900">{{ i + 1 }}. {{ item.title }}</span>
                            <span class="block text-xs text-slate-600">{{ STATUS[item.status].label }}</span>
                            <span v-if="report.failed_stage === item.stage" class="mt-1 inline-block rounded bg-red-700 px-1.5 py-0.5 text-[11px] font-bold uppercase text-white">First broken stage</span>
                        </span>
                    </button>
                </li>
            </ol>
        </div>

        <section class="card space-y-4" aria-live="polite">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-lg font-semibold text-slate-900">{{ number(stage.stage) }}. {{ stage.title }}</h3>
                <StatusBadge :status="stage.status" />
            </div>

            <div>
                <h4 class="label">What was checked</h4>
                <p class="text-sm text-slate-800">{{ stage.checked }}</p>
            </div>
            <div v-if="stage.found">
                <h4 class="label">What was found</h4>
                <pre class="overflow-x-auto rounded-md bg-slate-900 p-3 text-xs leading-relaxed text-slate-100" tabindex="0">{{ stage.found }}</pre>
            </div>
            <div>
                <h4 class="label">{{ stage.status === 'fail' ? 'Why it failed' : 'What it means' }}</h4>
                <p class="text-sm text-slate-800">{{ stage.explanation }}</p>
            </div>

            <div v-if="stage.hint_count" class="border-t border-slate-200 pt-4">
                <ol v-if="stage.hints.length" class="mb-3 space-y-2">
                    <li v-for="(hint, i) in stage.hints" :key="i" class="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm text-indigo-950">
                        <strong>{{ hintNames[i] }}:</strong> {{ hint }}
                    </li>
                </ol>
                <button v-if="!readOnly && stage.hints.length < stage.hint_count" type="button" class="btn-secondary" @click="revealHint">
                    💡 {{ hintLabel }} ({{ stage.hints.length + 1 }}/{{ stage.hint_count }})
                </button>
            </div>
        </section>

        <section class="card">
            <h3 class="text-sm font-semibold text-slate-900">Lab completion checks</h3>
            <ul class="mt-2 space-y-1">
                <li v-for="check in report.completion.checks" :key="check.label" class="flex gap-2 text-sm">
                    <span :class="check.passed ? 'text-emerald-800' : 'text-red-800'" class="w-16 shrink-0 font-semibold">{{ check.passed ? '✓ Met' : '✕ Not yet' }}</span>
                    <span class="break-all text-slate-800">{{ check.label }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
