<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    student: { type: Object, required: true },
    labs: { type: Array, required: true },
});
</script>

<template>
    <Head :title="student.name" />

    <AuthenticatedLayout>
        <template #header>
            <Link :href="route('instructor.index')" class="text-sm text-indigo-800 underline">← All students</Link>
            <h1 class="text-xl font-semibold text-slate-900">{{ student.name }}</h1>
            <p class="text-sm text-slate-600">{{ student.email }}</p>
        </template>

        <div class="mx-auto max-w-4xl space-y-4 p-4 sm:p-6 lg:p-8">
            <p v-if="!labs.length" class="card text-sm">This student has not started any lab.</p>
            <section v-for="lab in labs" :key="lab.position" class="card space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold">{{ lab.position }}. {{ lab.title }}</h2>
                    <p class="text-sm font-semibold">
                        <span v-if="lab.status === 'completed'" class="text-emerald-800">✓ Completed</span>
                        <span v-else-if="lab.stuck_stage" class="text-red-800">✕ Stuck at: {{ lab.stuck_stage }}</span>
                        <span v-else class="text-amber-900">… In progress</span>
                    </p>
                </div>
                <p class="text-sm text-slate-600">{{ lab.visits }} site visit(s) · {{ lab.hints.length ? lab.hints.map((h) => `${h.stage}: hint ${h.level}`).join(', ') : 'no hints used' }}</p>
                <div v-if="lab.last_failure" class="rounded-md bg-slate-50 p-3 text-sm">
                    <p class="font-semibold">Last diagnosis of {{ lab.last_url }}: {{ lab.last_failure.title }}</p>
                    <p class="text-slate-700">{{ lab.last_failure.explanation }}</p>
                </div>
                <details v-if="lab.events.length" class="text-sm">
                    <summary class="cursor-pointer font-semibold">Recent activity</summary>
                    <ul class="mt-2 space-y-1">
                        <li v-for="event in lab.events" :key="event.id"><span class="font-mono text-xs text-slate-500">{{ event.at }}</span> {{ event.message }}</li>
                    </ul>
                </details>
                <Link v-if="lab.instance_id" :href="route('instances.show', lab.instance_id)" class="btn-secondary">Open their lab (read-only)</Link>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
