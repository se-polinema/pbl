<script setup>
defineProps({
    rows: { type: Array, default: null },
});
</script>

<template>
    <div v-if="rows?.length" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        <p class="font-medium">Rejected rows (nothing was created for them):</p>
        <ul class="mt-2 list-disc ps-5">
            <li v-for="row in rows" :key="row.row">Row {{ row.row }}: {{ row.reason }}</li>
        </ul>
    </div>
</template>
