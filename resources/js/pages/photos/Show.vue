<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookmarkCheck,
    ExternalLink,
    LoaderCircle,
    Pencil,
} from '@lucide/vue';
import { computed } from 'vue';
import ApiBadge from '@/components/story/ApiBadge.vue';
import NasaImage from '@/components/story/NasaImage.vue';
import StarRating from '@/components/story/StarRating.vue';
import InputError from '@/components/InputError.vue';
import { accents, formatDate } from '@/lib/accent';
import type { ApiSource, ChapterSummary, MissionLog, Photo } from '@/types';

const props = defineProps<{
    nasaId: string;
    photo: Photo | null;
    missing: boolean;
    api: ApiSource;
    chapter: ChapterSummary | null;
    moment: string | null;
    logEntry: MissionLog | null;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const backHref = computed(() =>
    props.chapter
        ? `/chapters/${props.chapter.slug}${props.moment ? `?moment=${props.moment}` : ''}`
        : '/',
);

const form = useForm({
    nasa_id: props.nasaId,
    chapter: props.chapter?.slug ?? null,
    rating: 4,
    note: '',
});

function save() {
    form.post('/mission-log', { preserveScroll: true });
}
</script>

<template>
    <Head :title="photo?.title ?? 'Photo not found'" />

    <div class="animate-liftoff mx-auto max-w-7xl px-4 py-8 sm:px-6">
        <Link
            :href="backHref"
            class="inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white"
        >
            <ArrowLeft class="size-4" />
            {{ chapter ? `Back to ${chapter.title}` : 'Back to the journey' }}
        </Link>

        <!-- NASA removed it -->
        <div v-if="missing" class="mx-auto mt-16 max-w-xl text-center">
            <p
                class="font-mono text-xs tracking-widest text-amber-300 uppercase"
            >
                404 · Lost in space
            </p>
            <h1 class="mt-3 text-3xl font-bold text-white">
                This photo is no longer in NASA's library
            </h1>
            <p class="mt-3 text-slate-400">
                NASA's API answered, but it has no photo with the id
                <code class="text-slate-300">{{ nasaId }}</code>. It may have
                been renamed or removed.
            </p>
        </div>

        <!-- NASA unreachable and no saved copy -->
        <div v-else-if="!photo" class="mx-auto mt-16 max-w-xl text-center">
            <p
                class="font-mono text-xs tracking-widest text-amber-300 uppercase"
            >
                Signal lost
            </p>
            <h1 class="mt-3 text-3xl font-bold text-white">
                NASA can't be reached right now
            </h1>
            <p class="mt-3 text-slate-400">
                There's no saved copy of this photo yet. Please try again in a
                minute.
            </p>
        </div>

        <div
            v-else
            class="mt-6 grid grid-cols-1 gap-10 lg:grid-cols-[minmax(0,1fr)_380px]"
        >
            <figure>
                <a
                    :href="photo.image_url ?? photo.thumb_url ?? '#'"
                    target="_blank"
                    rel="noopener"
                    class="block"
                >
                    <NasaImage
                        :src="photo.image_url"
                        :fallback="photo.thumb_url"
                        :alt="photo.title"
                        eager
                        class="max-h-[75vh] min-h-64 w-full rounded-2xl border border-white/10"
                        img-class="object-contain"
                    />
                </a>
                <figcaption
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500"
                >
                    <span
                        >Image: NASA{{
                            photo.photographer ? ` / ${photo.photographer}` : ''
                        }}</span
                    >
                    <ApiBadge :api="api" />
                </figcaption>
            </figure>

            <div class="space-y-8">
                <div>
                    <p
                        v-if="chapter"
                        class="font-mono text-xs tracking-[0.25em] uppercase"
                        :class="accents[chapter.accent].text"
                    >
                        {{ chapter.title }} · {{ chapter.era }}
                    </p>
                    <h1 class="mt-2 text-2xl font-bold text-white">
                        {{ photo.title }}
                    </h1>
                    <dl
                        class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm"
                    >
                        <dt class="text-slate-500">Date</dt>
                        <dd class="text-slate-300">
                            {{ formatDate(photo.date_created) }}
                        </dd>
                        <dt class="text-slate-500">NASA center</dt>
                        <dd class="text-slate-300">
                            {{ photo.center ?? 'Unknown' }}
                        </dd>
                        <dt class="text-slate-500">NASA id</dt>
                        <dd class="font-mono text-xs break-all text-slate-300">
                            {{ photo.nasa_id }}
                        </dd>
                    </dl>
                    <p
                        class="mt-4 text-sm leading-relaxed whitespace-pre-line text-slate-400"
                    >
                        {{
                            photo.description ||
                            'NASA gives no description for this photo.'
                        }}
                    </p>
                    <ul
                        v-if="photo.keywords.length"
                        class="mt-4 flex flex-wrap gap-1.5"
                    >
                        <li
                            v-for="k in photo.keywords"
                            :key="k"
                            class="rounded-full border border-white/10 px-2 py-0.5 text-[11px] text-slate-400"
                        >
                            {{ k }}
                        </li>
                    </ul>
                    <a
                        :href="photo.nasa_url"
                        target="_blank"
                        rel="noopener"
                        class="mt-4 inline-flex items-center gap-1 text-sm text-sky-300 hover:underline"
                    >
                        View on images.nasa.gov <ExternalLink class="size-3" />
                    </a>
                </div>

                <!-- Mission Log panel -->
                <section
                    class="rounded-2xl border border-white/10 bg-white/[0.03] p-5"
                    aria-label="Mission Log"
                >
                    <h2 class="font-semibold text-white">Mission Log</h2>

                    <p v-if="!user" class="mt-2 text-sm text-slate-400">
                        <Link href="/login" class="text-sky-300 underline"
                            >Log in</Link
                        >
                        or
                        <Link href="/register" class="text-sky-300 underline"
                            >create an account</Link
                        >
                        to save this photo with your own notes and rating.
                    </p>

                    <div v-else-if="logEntry" class="mt-3 space-y-3">
                        <p
                            class="inline-flex items-center gap-1.5 text-sm text-amber-200"
                        >
                            <BookmarkCheck class="size-4" /> In your Mission Log
                        </p>
                        <StarRating :model-value="logEntry.rating" readonly />
                        <p
                            v-if="logEntry.note"
                            class="text-sm text-slate-300 italic"
                        >
                            "{{ logEntry.note }}"
                        </p>
                        <Link
                            :href="`/mission-log/${logEntry.id}/edit`"
                            class="inline-flex items-center gap-1.5 text-sm text-sky-300 hover:underline"
                        >
                            <Pencil class="size-3.5" /> Edit note and rating
                        </Link>
                    </div>

                    <form v-else class="mt-3 space-y-4" @submit.prevent="save">
                        <div>
                            <span class="mb-1 block text-sm text-slate-400"
                                >Your rating</span
                            >
                            <StarRating v-model="form.rating" />
                            <InputError :message="form.errors.rating" />
                        </div>
                        <div>
                            <label
                                for="note"
                                class="mb-1 block text-sm text-slate-400"
                                >Note (optional)</label
                            >
                            <textarea
                                id="note"
                                v-model="form.note"
                                rows="3"
                                maxlength="1000"
                                placeholder="Why does this photo matter to you?"
                                class="w-full rounded-lg border border-white/15 bg-black/30 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-sky-300 focus:outline-none"
                            />
                            <InputError :message="form.errors.note" />
                        </div>
                        <InputError :message="form.errors.nasa_id" />
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-white px-5 py-2.5 font-semibold text-slate-900 transition hover:bg-sky-100 disabled:opacity-60"
                        >
                            <LoaderCircle
                                v-if="form.processing"
                                class="size-4 animate-spin"
                            />
                            Save to Mission Log
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</template>
