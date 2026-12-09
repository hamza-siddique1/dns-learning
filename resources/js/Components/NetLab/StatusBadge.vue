<script setup>
import { STATUS } from '@/netlab';

defineProps({ status: { type: String, required: true } });
</script>

<template>
    <span :class="STATUS[status].badge" class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-semibold">
        <span aria-hidden="true">{{ STATUS[status].icon }}</span>
        {{ STATUS[status].label }}
    </span>
</template>
