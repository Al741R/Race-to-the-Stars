<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BookmarkCheck } from '@lucide/vue';
import NasaImage from '@/components/story/NasaImage.vue';
import type { Photo } from '@/types';

defineProps<{ photo: Photo; href: string; saved?: boolean }>();
</script>

<template>
    <Link
        :href="href"
        class="group block overflow-hidden rounded-xl border border-white/10 bg-white/[0.03] transition duration-300 hover:-translate-y-1 hover:border-white/30 hover:bg-white/[0.06] focus-visible:outline-2 focus-visible:outline-sky-300"
    >
        <div class="relative aspect-[4/3]">
            <NasaImage
                :src="photo.thumb_url"
                :fallback="photo.image_url"
                :alt="photo.title"
                class="h-full w-full"
                img-class="object-cover transition duration-700 group-hover:scale-105"
            />
            <span
                v-if="saved"
                class="absolute top-2 right-2 inline-flex items-center gap-1 rounded-full bg-black/70 px-2 py-0.5 text-[11px] text-amber-200"
            >
                <BookmarkCheck class="size-3" /> In your log
            </span>
        </div>
        <div class="p-3">
            <p class="line-clamp-2 text-sm font-medium text-slate-100">
                {{ photo.title }}
            </p>
            <p class="mt-1 font-mono text-[11px] text-slate-500">
                {{ photo.date_created ?? 'Undated' }} ·
                {{ photo.center ?? 'NASA' }}
            </p>
        </div>
    </Link>
</template>
