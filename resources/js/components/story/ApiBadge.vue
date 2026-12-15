<script setup lang="ts">
import { computed } from 'vue';
import type { ApiSource } from '@/types';

/**
 * Shows where the data came from and how long the server took to get it.
 * Handy for the "load time before/after caching" part of the report.
 */
const props = defineProps<{ api: ApiSource }>();

const label = computed(
    () =>
        ({
            live: 'Live from NASA',
            cache: 'From cache',
            stale: 'Saved copy (NASA unreachable)',
            snapshot: 'Offline snapshot (NASA unreachable)',
            offline: 'NASA unreachable',
        })[props.api.source],
);

const tone = computed(() =>
    props.api.source === 'live' || props.api.source === 'cache'
        ? 'border-emerald-400/30 text-emerald-200'
        : 'border-amber-400/40 text-amber-200',
);
</script>

<template>
    <span
        class="inline-flex items-center gap-2 rounded-full border bg-black/40 px-3 py-1 font-mono text-[11px] tracking-wide backdrop-blur"
        :class="tone"
        :title="`Data source: ${api.source}. Server time spent getting it: ${api.ms} ms.`"
        data-test="api-badge"
    >
        <span
            class="size-1.5 rounded-full"
            :class="
                api.source === 'live' || api.source === 'cache'
                    ? 'bg-emerald-400'
                    : 'bg-amber-400'
            "
        />
        {{ label }} · {{ api.ms }} ms
    </span>
</template>
