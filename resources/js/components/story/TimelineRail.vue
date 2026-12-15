<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { accents } from '@/lib/accent';
import type { ChapterSummary } from '@/types';

/**
 * The timeline rail: the story's chapters in order, with the current one lit.
 * On the intro page it jumps to sections (anchors); elsewhere it links to pages.
 */
const props = withDefaults(
    defineProps<{
        chapters: ChapterSummary[];
        active?: string | null;
        anchors?: boolean;
    }>(),
    { active: null, anchors: false },
);

function href(slug: string) {
    return props.anchors ? `#${slug}` : `/chapters/${slug}`;
}
</script>

<template>
    <nav aria-label="Story timeline">
        <!-- Desktop: vertical rail on the left -->
        <ol
            class="relative hidden space-y-6 border-l border-white/10 pl-6 lg:block"
        >
            <li
                v-for="(chapter, i) in chapters"
                :key="chapter.slug"
                class="relative"
            >
                <span
                    class="absolute top-1.5 -left-[29px] size-2.5 rounded-full transition-all duration-500"
                    :class="
                        active === chapter.slug
                            ? accents[chapter.accent].dot + ' scale-125'
                            : 'bg-white/25'
                    "
                />
                <component
                    :is="anchors ? 'a' : Link"
                    :href="href(chapter.slug)"
                    class="group block"
                    :aria-current="active === chapter.slug ? 'step' : undefined"
                >
                    <span
                        class="block font-mono text-[10px] tracking-widest text-slate-500 uppercase"
                    >
                        {{ String(i + 1).padStart(2, '0') }} · {{ chapter.era }}
                    </span>
                    <span
                        class="block text-sm transition-colors"
                        :class="
                            active === chapter.slug
                                ? accents[chapter.accent].text +
                                  ' font-semibold'
                                : 'text-slate-400 group-hover:text-white'
                        "
                    >
                        {{ chapter.title }}
                    </span>
                </component>
            </li>
        </ol>

        <!-- Mobile: horizontal strip -->
        <ol class="-mx-4 flex snap-x gap-2 overflow-x-auto px-4 pb-2 lg:hidden">
            <li
                v-for="chapter in chapters"
                :key="chapter.slug"
                class="snap-start"
            >
                <component
                    :is="anchors ? 'a' : Link"
                    :href="href(chapter.slug)"
                    class="block rounded-full border px-3 py-1.5 text-xs whitespace-nowrap transition"
                    :class="
                        active === chapter.slug
                            ? [
                                  accents[chapter.accent].border,
                                  accents[chapter.accent].text,
                                  'bg-white/5',
                              ]
                            : 'border-white/10 text-slate-400'
                    "
                >
                    {{ chapter.title }}
                </component>
            </li>
        </ol>
    </nav>
</template>
