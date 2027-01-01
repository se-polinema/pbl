<script setup>
import { TooltipContent, TooltipPortal, TooltipProvider, TooltipRoot, TooltipTrigger } from 'reka-ui';

defineProps({ content: { type: String, required: true } });
</script>

<template>
    <TooltipProvider :delay-duration="300">
        <TooltipRoot>
            <!-- The slot holds one focusable element. -->
            <TooltipTrigger as-child><slot /></TooltipTrigger>
            <TooltipPortal>
                <TooltipContent :side-offset="4" class="z-50 max-w-xs rounded border border-border bg-surface-raised px-2 py-1 text-xs text-text shadow-md">{{ content }}</TooltipContent>
            </TooltipPortal>
        </TooltipRoot>
    </TooltipProvider>
</template>
