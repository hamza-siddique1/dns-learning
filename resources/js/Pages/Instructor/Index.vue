<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    labs: { type: Array, required: true },
    students: { type: Array, required: true },
});
</script>

<template>
    <Head title="Student progress" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-slate-900">Student progress</h1>
        </template>

        <div class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
            <p v-if="!students.length" class="card text-sm">No students yet.</p>
            <div v-else class="card overflow-x-auto !p-0">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left">
                        <tr>
                            <th scope="col" class="sticky left-0 bg-slate-50 p-3">Student</th>
                            <th scope="col" class="p-3">XP</th>
                            <th v-for="lab in labs" :key="lab.id" scope="col" class="p-3" :title="lab.title">Lab {{ lab.position }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="student in students" :key="student.id">
                            <th scope="row" class="sticky left-0 bg-white p-3 text-left">
                                <Link :href="route('instructor.student', student.id)" class="font-semibold text-indigo-800 underline">{{ student.name }}</Link>
                                <span class="block text-xs font-normal text-slate-600">{{ student.completed }}/{{ labs.length }} completed</span>
                            </th>
                            <td class="p-3 font-mono">{{ student.xp }}</td>
                            <td v-for="lab in labs" :key="lab.id" class="p-3 align-top">
                                <span v-if="!student.labs[lab.id]" class="text-slate-500">– Not started</span>
                                <span v-else-if="student.labs[lab.id].status === 'completed'" class="font-semibold text-emerald-800">✓ Done</span>
                                <span v-else-if="student.labs[lab.id].stuck_stage" class="font-semibold text-red-800">✕ Stuck: {{ student.labs[lab.id].stuck_stage }}</span>
                                <span v-else class="text-amber-900">… Started</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <ol class="mt-4 grid gap-1 text-sm text-slate-600 sm:grid-cols-2">
                <li v-for="lab in labs" :key="lab.id">Lab {{ lab.position }}: {{ lab.title }}</li>
            </ol>
        </div>
    </AuthenticatedLayout>
</template>
