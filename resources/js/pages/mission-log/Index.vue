<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CircleAlert, Pencil, Trash2 } from '@lucide/vue';
import NasaImage from '@/components/story/NasaImage.vue';
import StarRating from '@/components/story/StarRating.vue';
import type { MissionLog } from '@/types';

defineProps<{
    logs: {
        data: MissionLog[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    stats: { count: number; average: number; missing: number };
    chapters: Record<string, string>;
}>();

function remove(log: MissionLog) {
    if (window.confirm(`Remove "${log.title}" from your Mission Log?`)) {
        router.delete(`/mission-log/${log.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Mission Log" />

    <div class="animate-liftoff mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <p class="font-mono text-xs tracking-[0.3em] text-sky-300 uppercase">
            Your private record
        </p>
        <h1 class="mt-2 text-4xl font-bold text-white">Mission Log</h1>
        <p class="mt-2 max-w-2xl text-slate-400">
            Photos you saved along the journey, with your notes and ratings.
            Only you can see or change them.
        </p>

        <dl class="mt-8 grid grid-cols-3 gap-3 sm:max-w-lg">
            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
                <dt class="text-xs text-slate-500">Photos logged</dt>
                <dd class="mt-1 text-2xl font-bold text-white">
                    {{ stats.count }}
                </dd>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
                <dt class="text-xs text-slate-500">Average rating</dt>
                <dd class="mt-1 text-2xl font-bold text-white">
                    {{ stats.count ? stats.average : '–' }}
                </dd>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
                <dt class="text-xs text-slate-500">Gone from NASA</dt>
                <dd
                    class="mt-1 text-2xl font-bold"
                    :class="stats.missing ? 'text-amber-300' : 'text-white'"
                >
                    {{ stats.missing }}
                </dd>
            </div>
        </dl>

        <div
            v-if="!logs.data.length"
            class="mt-12 rounded-2xl border border-dashed border-white/15 p-12 text-center"
        >
            <p class="text-slate-300">Your log is empty.</p>
            <Link
                href="/chapters/mercury-gemini"
                class="mt-3 inline-block text-sky-300 underline"
            >
                Start at chapter 1 and save a photo
            </Link>
        </div>

        <ul v-else class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="(log, i) in logs.data"
                :key="log.id"
                v-reveal="(i % 3) * 80"
                class="flex flex-col overflow-hidden rounded-2xl border bg-white/[0.03]"
                :class="
                    log.missing_since
                        ? 'border-amber-400/40'
                        : 'border-white/10'
                "
            >
                <component
                    :is="log.missing_since ? 'div' : Link"
                    :href="
                        log.missing_since
                            ? undefined
                            : `/photos/${encodeURIComponent(log.nasa_id)}${log.chapter ? `?chapter=${log.chapter}` : ''}`
                    "
                    class="relative block aspect-[4/3]"
                >
                    <NasaImage
                        :src="log.thumb_url"
                        :fallback="log.image_url"
                        :alt="log.title"
                        class="h-full w-full"
                    />
                    <span
                        v-if="log.missing_since"
                        class="absolute inset-x-0 bottom-0 flex items-center gap-1.5 bg-amber-500/90 px-3 py-1.5 text-xs font-medium text-black"
                    >
                        <CircleAlert class="size-3.5" /> No longer in NASA's
                        library
                    </span>
                </component>

                <div class="flex flex-1 flex-col p-4">
                    <p
                        v-if="log.chapter"
                        class="font-mono text-[10px] tracking-widest text-slate-500 uppercase"
                    >
                        {{ chapters[log.chapter] ?? log.chapter }}
                    </p>
                    <h2 class="mt-1 line-clamp-2 font-semibold text-white">
                        {{ log.title }}
                    </h2>
                    <StarRating
                        class="mt-2"
                        :model-value="log.rating"
                        readonly
                        size="size-4"
                    />
                    <p
                        v-if="log.note"
                        class="mt-2 line-clamp-3 text-sm text-slate-400 italic"
                    >
                        "{{ log.note }}"
                    </p>

                    <div class="mt-auto flex gap-2 pt-4">
                        <Link
                            :href="`/mission-log/${log.id}/edit`"
                            class="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-3 py-1.5 text-xs text-slate-300 transition hover:bg-white/5"
                        >
                            <Pencil class="size-3.5" /> Edit
                        </Link>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full border border-rose-400/30 px-3 py-1.5 text-xs text-rose-300 transition hover:bg-rose-400/10"
                            @click="remove(log)"
                        >
                            <Trash2 class="size-3.5" /> Remove
                        </button>
                    </div>
                </div>
            </li>
        </ul>

        <nav
            v-if="logs.links.length > 3"
            class="mt-10 flex flex-wrap justify-center gap-1"
            aria-label="Pages"
        >
            <component
                :is="link.url ? Link : 'span'"
                v-for="link in logs.links"
                :key="link.label"
                :href="link.url ?? undefined"
                preserve-scroll
                class="rounded-md px-3 py-1.5 text-sm"
                :class="
                    link.active
                        ? 'bg-white text-slate-900'
                        : link.url
                          ? 'text-slate-300 hover:bg-white/5'
                          : 'text-slate-600'
                "
                v-html="link.label"
            />
        </nav>
    </div>
</template>
