<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({ labs: { type: Array, required: true } });

const open = (lab) => router.post(route('labs.start', lab.slug));
</script>

<template>
    <Head title="Labs" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-slate-900">Labs</h1>
            <p class="mt-1 text-sm text-slate-600">Practise on simulated domains and servers. Nothing here touches a real network.</p>
        </template>

        <ul class="mx-auto grid max-w-7xl gap-4 p-4 sm:grid-cols-2 sm:p-6 lg:grid-cols-3 lg:p-8">
            <li v-for="lab in labs" :key="lab.slug" class="card flex flex-col gap-3">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="font-semibold text-slate-900">{{ lab.position }}. {{ lab.title }}</h2>
                    <span v-if="lab.status === 'completed'" class="shrink-0 rounded-full border border-emerald-600 bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-900">✓ Completed</span>
                    <span v-else-if="lab.status" class="shrink-0 rounded-full border border-amber-600 bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">… In progress</span>
                </div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ lab.difficulty }} · {{ lab.xp }} XP<template v-if="lab.guided"> · Guided</template></p>
                <p class="grow text-sm text-slate-700">{{ lab.story }}</p>
                <button type="button" :class="lab.status === 'completed' ? 'btn-secondary' : 'btn-primary'" @click="open(lab)">
                    {{ lab.status === 'completed' ? 'Review' : lab.status ? 'Continue' : 'Start lab' }}
                </button>
            </li>
        </ul>
    </AuthenticatedLayout>
</template>
