<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CircleAlert, LoaderCircle, Trash2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import NasaImage from '@/components/story/NasaImage.vue';
import StarRating from '@/components/story/StarRating.vue';
import type { MissionLog } from '@/types';

const props = defineProps<{ log: MissionLog; chapter: string | null }>();

const form = useForm({
    rating: props.log.rating,
    note: props.log.note ?? '',
});

function save() {
    form.put(`/mission-log/${props.log.id}`);
}

function remove() {
    if (window.confirm('Remove this photo from your Mission Log?')) {
        router.delete(`/mission-log/${props.log.id}`);
    }
}
</script>

<template>
    <Head title="Edit log entry" />

    <div class="animate-liftoff mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <Link
            href="/mission-log"
            class="inline-flex items-center gap-1 text-sm text-slate-400 hover:text-white"
        >
            <ArrowLeft class="size-4" /> Back to Mission Log
        </Link>

        <div
            class="mt-6 grid grid-cols-1 gap-8 sm:grid-cols-[220px_minmax(0,1fr)]"
        >
            <div>
                <NasaImage
                    :src="log.thumb_url"
                    :fallback="log.image_url"
                    :alt="log.title"
                    class="aspect-[4/3] w-full rounded-xl border border-white/10"
                />
                <p
                    v-if="log.missing_since"
                    class="mt-2 flex items-start gap-1.5 text-xs text-amber-300"
                >
                    <CircleAlert class="mt-0.5 size-3.5 shrink-0" /> NASA no
                    longer has this photo. Your note is kept.
                </p>
            </div>

            <form class="space-y-6" @submit.prevent="save">
                <div>
                    <p
                        v-if="chapter"
                        class="font-mono text-[10px] tracking-widest text-slate-500 uppercase"
                    >
                        {{ chapter }}
                    </p>
                    <h1 class="mt-1 text-2xl font-bold text-white">
                        {{ log.title }}
                    </h1>
                    <p class="mt-1 font-mono text-xs text-slate-500">
                        {{ log.nasa_id }}
                    </p>
                </div>

                <div>
                    <span class="mb-1 block text-sm text-slate-400"
                        >Rating</span
                    >
                    <StarRating v-model="form.rating" />
                    <InputError :message="form.errors.rating" />
                </div>

                <div>
                    <label for="note" class="mb-1 block text-sm text-slate-400"
                        >Note</label
                    >
                    <textarea
                        id="note"
                        v-model="form.note"
                        rows="5"
                        maxlength="1000"
                        class="w-full rounded-lg border border-white/15 bg-black/30 px-3 py-2 text-sm text-slate-100 focus:border-sky-300 focus:outline-none"
                    />
                    <p class="text-right text-xs text-slate-600">
                        {{ form.note.length }} / 1000
                    </p>
                    <InputError :message="form.errors.note" />
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-2.5 font-semibold text-slate-900 transition hover:bg-sky-100 disabled:opacity-60"
                    >
                        <LoaderCircle
                            v-if="form.processing"
                            class="size-4 animate-spin"
                        />
                        Save changes
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-full border border-rose-400/30 px-5 py-2.5 text-sm text-rose-300 transition hover:bg-rose-400/10"
                        @click="remove"
                    >
                        <Trash2 class="size-4" /> Remove
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
