<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, LoaderCircle } from '@lucide/vue';
import { computed, ref } from 'vue';
import ApiBadge from '@/components/story/ApiBadge.vue';
import PhotoCard from '@/components/story/PhotoCard.vue';
import TimelineRail from '@/components/story/TimelineRail.vue';
import { accents } from '@/lib/accent';
import type { Accent, ApiSource, ChapterSummary, Moment, Photo } from '@/types';

const props = defineProps<{
    chapter: {
        slug: string;
        number: number;
        title: string;
        era: string;
        kicker: string;
        accent: Accent;
        intro: string;
        outro: string;
        moments: Moment[];
    };
    chapters: ChapterSummary[];
    neighbours: {
        previous: ChapterSummary | null;
        next: ChapterSummary | null;
    };
    moment: string;
    photos: Photo[];
    gallery: ApiSource & { page: number; total: number; has_more: boolean };
    savedIds: string[];
}>();

const accent = computed(() => accents[props.chapter.accent]);
const currentMoment = computed(() =>
    props.chapter.moments.find((m) => m.slug === props.moment),
);
const loading = ref(false);

// Switch moment: only the gallery props are reloaded, and the list starts over.
function showMoment(slug: string) {
    if (slug === props.moment) {
        return;
    }

    router.get(
        `/chapters/${props.chapter.slug}`,
        { moment: slug },
        {
            only: ['photos', 'gallery', 'moment'],
            reset: ['photos'],
            preserveScroll: true,
            preserveState: true,
            onStart: () => (loading.value = true),
            onFinish: () => (loading.value = false),
        },
    );
}

// Load more: ask the server for the next page; Inertia appends it (merge prop).
function loadMore() {
    router.get(
        `/chapters/${props.chapter.slug}`,
        { moment: props.moment, page: props.gallery.page + 1 },
        {
            only: ['photos', 'gallery'],
            preserveScroll: true,
            preserveState: true,
            replace: true,
            onStart: () => (loading.value = true),
            onFinish: () => (loading.value = false),
        },
    );
}

function photoHref(photo: Photo) {
    return `/photos/${encodeURIComponent(photo.nasa_id)}?chapter=${props.chapter.slug}&moment=${props.moment}`;
}
</script>

<template>
    <Head :title="chapter.title" />

    <div
        :key="chapter.slug"
        class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 py-10 sm:px-6 lg:grid-cols-[200px_minmax(0,1fr)]"
    >
        <aside class="min-w-0 lg:sticky lg:top-24 lg:self-start">
            <Link
                href="/"
                class="mb-6 hidden items-center gap-1 text-xs text-slate-500 hover:text-slate-300 lg:inline-flex"
            >
                <ArrowLeft class="size-3" /> Back to the intro
            </Link>
            <TimelineRail :chapters="chapters" :active="chapter.slug" />
        </aside>

        <div class="min-w-0">
            <!-- Chapter opening -->
            <header
                class="animate-liftoff relative overflow-hidden rounded-3xl border border-white/10 p-8 sm:p-12"
            >
                <div
                    class="absolute inset-0 bg-gradient-to-br to-transparent"
                    :class="accent.glow"
                />
                <div class="relative">
                    <p
                        class="font-mono text-xs tracking-[0.3em] uppercase"
                        :class="accent.text"
                    >
                        Chapter {{ chapter.number }} of {{ chapters.length }} ·
                        {{ chapter.era }}
                    </p>
                    <h1
                        class="mt-3 text-4xl font-bold tracking-tight text-white sm:text-6xl"
                    >
                        {{ chapter.title }}
                    </h1>
                    <p class="mt-3 text-xl text-slate-300 italic">
                        {{ chapter.kicker }}
                    </p>
                    <p class="mt-6 max-w-3xl leading-relaxed text-slate-300">
                        {{ chapter.intro }}
                    </p>
                </div>
            </header>

            <!-- Moments: each one is a separate query to the NASA API -->
            <section class="mt-10" aria-label="Moments in this chapter">
                <div
                    class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                    role="tablist"
                >
                    <button
                        v-for="(m, i) in chapter.moments"
                        :key="m.slug"
                        type="button"
                        role="tab"
                        :aria-selected="m.slug === moment"
                        class="rounded-xl border p-4 text-left transition"
                        :class="
                            m.slug === moment
                                ? [accent.border, 'bg-white/[0.06]']
                                : 'border-white/10 hover:border-white/25 hover:bg-white/[0.03]'
                        "
                        @click="showMoment(m.slug)"
                    >
                        <span
                            class="font-mono text-[10px] tracking-widest text-slate-500 uppercase"
                        >
                            {{ String(i + 1).padStart(2, '0') }} · {{ m.years }}
                        </span>
                        <span
                            class="mt-1 block font-semibold"
                            :class="
                                m.slug === moment
                                    ? accent.text
                                    : 'text-slate-200'
                            "
                        >
                            {{ m.title }}
                        </span>
                    </button>
                </div>

                <div
                    class="mt-6 flex flex-wrap items-center justify-between gap-3"
                >
                    <p class="text-slate-400">{{ currentMoment?.caption }}</p>
                    <div class="flex items-center gap-3">
                        <span class="font-mono text-xs text-slate-500"
                            >{{ gallery.total.toLocaleString() }} photos in
                            NASA's library</span
                        >
                        <ApiBadge :api="gallery" />
                    </div>
                </div>

                <div
                    v-if="photos.length"
                    class="mt-6 grid grid-cols-2 gap-4 transition-opacity md:grid-cols-3 xl:grid-cols-4"
                    :class="loading ? 'opacity-60' : ''"
                >
                    <PhotoCard
                        v-for="photo in photos"
                        :key="photo.nasa_id"
                        :photo="photo"
                        :href="photoHref(photo)"
                        :saved="savedIds.includes(photo.nasa_id)"
                    />
                </div>
                <div
                    v-else
                    class="mt-6 rounded-xl border border-amber-400/30 bg-amber-400/5 p-8 text-center text-amber-100"
                >
                    NASA's library can't be reached right now and there is no
                    saved copy of this moment yet. Try again in a minute.
                </div>

                <div v-if="gallery.has_more" class="mt-8 text-center">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-full border border-white/20 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-white/5 disabled:opacity-50"
                        :disabled="loading"
                        @click="loadMore"
                    >
                        <LoaderCircle
                            v-if="loading"
                            class="size-4 animate-spin"
                        />
                        Load more photos
                    </button>
                </div>
            </section>

            <!-- Bridge to the next chapter -->
            <section v-reveal class="mt-20 border-t border-white/10 pt-12">
                <p
                    class="max-w-2xl text-xl leading-relaxed text-slate-300 italic"
                >
                    {{ chapter.outro }}
                </p>

                <div class="mt-8 flex flex-wrap gap-4">
                    <Link
                        v-if="neighbours.previous"
                        :href="`/chapters/${neighbours.previous.slug}`"
                        class="inline-flex items-center gap-2 rounded-full border border-white/15 px-5 py-2.5 text-sm text-slate-300 transition hover:bg-white/5"
                    >
                        <ArrowLeft class="size-4" />
                        {{ neighbours.previous.title }}
                    </Link>
                    <Link
                        v-if="neighbours.next"
                        :href="`/chapters/${neighbours.next.slug}`"
                        class="group inline-flex items-center gap-3 rounded-full bg-white px-6 py-3 font-semibold text-slate-900 transition hover:bg-sky-100"
                    >
                        Next: {{ neighbours.next.title }}
                        <span class="font-mono text-xs text-slate-500">
                            {{
                                gallery.source === 'snapshot'
                                    ? `${gallery.total} saved photos`
                                    : `${gallery.total.toLocaleString()} photos in NASA's library`
                            }}
                        </span>
                        <ArrowRight
                            class="size-4 transition group-hover:translate-x-1"
                        />
                    </Link>
                    <Link
                        v-else
                        href="/mission-log"
                        class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-slate-900 transition hover:bg-sky-100"
                    >
                        Review your Mission Log <ArrowRight class="size-4" />
                    </Link>
                </div>
            </section>
        </div>
    </div>
</template>
