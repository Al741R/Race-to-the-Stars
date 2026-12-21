<script setup lang="ts">
import { Deferred, Head, Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import ApiBadge from '@/components/story/ApiBadge.vue';
import NasaImage from '@/components/story/NasaImage.vue';
import TimelineRail from '@/components/story/TimelineRail.vue';
import { accents, formatDate } from '@/lib/accent';
import type { ApiSource, ChapterSummary, Photo } from '@/types';

type Chapter = ChapterSummary & { intro: string; moments: string[] };

defineProps<{
    intro: { title: string; kicker: string; body: string };
    hero: Photo | null;
    heroSource: ApiSource;
    chapters: Chapter[];
    covers?: Record<string, Photo | null>;
}>();

// Light up the rail for whichever chapter is in the middle of the screen.
const active = ref<string | null>(null);
let observer: IntersectionObserver | null = null;

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    active.value = entry.target.id;
                }
            }
        },
        { rootMargin: '-45% 0px -45% 0px' },
    );

    document
        .querySelectorAll('[data-chapter]')
        .forEach((el) => observer?.observe(el));
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <Head title="Race to the Stars" />

    <!-- Intro / hero -->
    <section
        class="relative flex min-h-[calc(100svh-3.5rem)] items-end overflow-hidden"
    >
        <div class="absolute inset-0">
            <NasaImage
                v-if="hero"
                :src="hero.image_url"
                :fallback="hero.thumb_url"
                :alt="hero.title"
                eager
                hide-fallback
                class="h-full w-full"
                img-class="object-cover animate-drift opacity-70"
            />
            <div
                class="absolute inset-0 bg-gradient-to-t from-[#05060f] via-[#05060f]/60 to-transparent"
            />
        </div>

        <div
            class="animate-liftoff relative mx-auto w-full max-w-7xl px-4 pb-16 sm:px-6 lg:pb-24"
        >
            <p
                class="font-mono text-xs tracking-[0.3em] text-sky-300 uppercase"
            >
                1959 → today
            </p>
            <h1
                class="mt-4 max-w-4xl text-4xl font-bold tracking-tight break-words text-white min-[400px]:text-5xl sm:text-7xl"
            >
                {{ intro.title }}
            </h1>
            <p class="mt-4 max-w-2xl text-lg text-slate-300 sm:text-xl">
                {{ intro.kicker }}
            </p>
            <p class="mt-6 max-w-2xl leading-relaxed text-slate-400">
                {{ intro.body }}
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a
                    href="#mercury-gemini"
                    class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-slate-900 transition hover:bg-sky-100"
                >
                    Begin the journey <ArrowDown class="size-4" />
                </a>
                <ApiBadge :api="heroSource" />
            </div>

            <p v-if="hero" class="mt-10 max-w-md text-xs text-slate-500">
                Background:
                <Link
                    :href="`/photos/${encodeURIComponent(hero.nasa_id)}?chapter=apollo`"
                    class="underline hover:text-slate-300"
                    >{{ hero.title }}</Link
                >, {{ formatDate(hero.date_created) }}.
            </p>
        </div>
    </section>

    <!-- Chapters, with the timeline rail beside them -->
    <div
        class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 py-16 sm:px-6 lg:grid-cols-[200px_minmax(0,1fr)]"
    >
        <aside class="min-w-0 lg:sticky lg:top-24 lg:self-start">
            <p
                class="mb-4 font-mono text-[10px] tracking-[0.3em] text-slate-500 uppercase"
            >
                Timeline
            </p>
            <TimelineRail :chapters="chapters" :active="active" anchors />
        </aside>

        <div class="min-w-0 space-y-28">
            <section
                v-for="(chapter, i) in chapters"
                :id="chapter.slug"
                :key="chapter.slug"
                data-chapter
                class="scroll-mt-24"
            >
                <div
                    v-reveal
                    class="grid grid-cols-1 items-center gap-8 md:grid-cols-2"
                    :class="i % 2 ? 'md:[&>*:first-child]:order-2' : ''"
                >
                    <Link
                        :href="`/chapters/${chapter.slug}`"
                        class="group relative block aspect-[4/3] overflow-hidden rounded-2xl border border-white/10"
                    >
                        <Deferred data="covers">
                            <template #fallback>
                                <div
                                    class="h-full w-full animate-pulse bg-slate-800/60"
                                />
                            </template>
                            <NasaImage
                                :src="covers?.[chapter.slug]?.image_url ?? null"
                                :fallback="covers?.[chapter.slug]?.thumb_url"
                                :alt="
                                    covers?.[chapter.slug]?.title ??
                                    chapter.title
                                "
                                class="h-full w-full"
                                img-class="object-cover transition duration-1000 group-hover:scale-105"
                            />
                        </Deferred>
                        <div
                            class="absolute inset-0 bg-gradient-to-tr to-transparent"
                            :class="accents[chapter.accent].glow"
                        />
                    </Link>

                    <div class="min-w-0">
                        <p
                            class="font-mono text-xs tracking-[0.25em] uppercase"
                            :class="accents[chapter.accent].text"
                        >
                            Chapter {{ i + 1 }} · {{ chapter.era }}
                        </p>
                        <h2
                            class="mt-3 text-3xl font-bold text-white sm:text-4xl"
                        >
                            {{ chapter.title }}
                        </h2>
                        <p class="mt-2 text-lg text-slate-300 italic">
                            {{ chapter.kicker }}
                        </p>
                        <p class="mt-4 leading-relaxed text-slate-400">
                            {{ chapter.intro }}
                        </p>

                        <ul class="mt-5 flex flex-wrap gap-2">
                            <li
                                v-for="moment in chapter.moments"
                                :key="moment"
                                class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-400"
                            >
                                {{ moment }}
                            </li>
                        </ul>

                        <Link
                            :href="`/chapters/${chapter.slug}`"
                            class="mt-6 inline-flex items-center gap-2 rounded-full border px-5 py-2.5 text-sm font-semibold transition hover:bg-white/5"
                            :class="[
                                accents[chapter.accent].border,
                                accents[chapter.accent].text,
                            ]"
                        >
                            Enter chapter {{ i + 1 }}
                            <ArrowRight class="size-4" />
                        </Link>
                    </div>
                </div>
            </section>

            <section
                v-reveal
                class="rounded-2xl border border-white/10 bg-white/[0.03] p-8 text-center"
            >
                <h2 class="text-2xl font-bold text-white">
                    Keep your own Mission Log
                </h2>
                <p class="mx-auto mt-2 max-w-xl text-slate-400">
                    Save the photos that stay with you, rate them, and write
                    down why. Your log is private to your account.
                </p>
                <Link
                    href="/mission-log"
                    class="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-slate-900 transition hover:bg-sky-100"
                >
                    Open my Mission Log <ArrowRight class="size-4" />
                </Link>
            </section>
        </div>
    </div>
</template>
