<script setup>
defineProps({
    row: { type: Object, required: true },
    figure: { type: Object, required: true }, // one of FIGURES
    value: { type: [String, Number], default: undefined },
});
</script>

<template>
    <!-- A class without a block has no figures; a missing one is not zero. -->
    <template v-if="value === undefined">
        <span v-if="row.enrolled !== false && !['teams', 'studentsWithoutTeam'].includes(figure.key)" class="text-muted">
            <span aria-hidden="true">—</span><span class="sr-only">no figure</span>
        </span>
    </template>
    <span
        v-else
        :class="[figure.flag && value > 0
            ? 'inline-block min-w-6 rounded-sm bg-warning-subtle px-1 text-center font-bold text-warning-text'
            : value === 0 || value === 'none' ? 'text-muted' : '', figure.text ? '' : 'whitespace-nowrap']"
    >{{ value }}</span>
</template>
