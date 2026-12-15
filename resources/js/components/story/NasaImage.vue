<script setup lang="ts">
import { ImageOff } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

/**
 * An image straight from NASA's CDN (images-assets.nasa.gov).
 * Lazy-loads, fades in when ready, falls back from the medium size to the
 * thumbnail, and shows a placeholder if both fail.
 */
const props = withDefaults(
    defineProps<{
        src: string | null;
        fallback?: string | null;
        alt: string;
        eager?: boolean;
        imgClass?: string;
        hideFallback?: boolean;
    }>(),
    {
        fallback: null,
        eager: false,
        imgClass: 'object-cover',
        hideFallback: false,
    },
);

const attempt = ref(0);
const loaded = ref(false);

watch(
    () => props.src,
    () => {
        attempt.value = 0;
        loaded.value = false;
    },
);

const sources = computed(() =>
    [props.src, props.fallback].filter(
        (s, i, all): s is string => !!s && all.indexOf(s) === i,
    ),
);
const current = computed(() => sources.value[attempt.value] ?? null);

function failed() {
    attempt.value++;
}
</script>

<template>
    <div class="relative overflow-hidden bg-slate-900">
        <div
            v-if="!loaded && current"
            class="absolute inset-0 animate-pulse bg-gradient-to-br from-slate-800 to-slate-900"
        />
        <img
            v-if="current"
            :key="current"
            :src="current"
            :alt="alt"
            :loading="eager ? 'eager' : 'lazy'"
            decoding="async"
            referrerpolicy="no-referrer"
            class="h-full w-full transition-opacity duration-700"
            :class="[imgClass, loaded ? 'opacity-100' : 'opacity-0']"
            @load="loaded = true"
            @error="failed"
        />
        <div
            v-else-if="!hideFallback"
            class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-4 text-center text-xs text-slate-400"
        >
            <ImageOff class="size-6" />
            <span>Image unavailable from NASA right now</span>
        </div>
    </div>
</template>
