<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { BookMarked, LogIn, LogOut, Rocket, Settings } from '@lucide/vue';
import { computed } from 'vue';
import { Toaster } from '@/components/ui/sonner';

/**
 * Dark "deep space" layout used by the whole story and the Mission Log.
 */
const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const path = computed(() => page.url.split('?')[0]);

function logout() {
    router.flushAll();
    router.post('/logout');
}
</script>

<template>
    <div
        class="starfield relative min-h-screen overflow-x-clip bg-[#05060f] text-slate-200 selection:bg-sky-400/30"
    >
        <header
            class="sticky top-0 z-40 border-b border-white/5 bg-[#05060f]/70 backdrop-blur-md"
        >
            <div
                class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6"
            >
                <Link
                    href="/"
                    class="flex items-center gap-2 font-semibold tracking-tight text-white"
                >
                    <Rocket class="size-5 -rotate-45 text-sky-300" />
                    <span>Race to the Stars</span>
                </Link>

                <nav class="flex items-center gap-1 text-sm">
                    <Link
                        href="/mission-log"
                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 transition hover:bg-white/5"
                        :class="
                            path.startsWith('/mission-log')
                                ? 'text-white'
                                : 'text-slate-400'
                        "
                    >
                        <BookMarked class="size-4" />
                        <span class="hidden sm:inline">Mission Log</span>
                    </Link>

                    <template v-if="user">
                        <Link
                            href="/settings/profile"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-slate-400 transition hover:bg-white/5 hover:text-white"
                            :title="`Signed in as ${user.name}`"
                        >
                            <Settings class="size-4" />
                            <span class="hidden max-w-32 truncate md:inline">{{
                                user.name
                            }}</span>
                        </Link>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-slate-400 transition hover:bg-white/5 hover:text-white"
                            data-test="logout-button"
                            @click="logout"
                        >
                            <LogOut class="size-4" />
                            <span class="hidden sm:inline">Log out</span>
                        </button>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-slate-400 transition hover:bg-white/5 hover:text-white"
                        >
                            <LogIn class="size-4" /> Log in
                        </Link>
                        <Link
                            href="/register"
                            class="hidden rounded-md bg-white px-3 py-1.5 font-medium text-slate-900 transition hover:bg-sky-100 sm:inline-block"
                        >
                            Sign up
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="relative">
            <slot />
        </main>

        <footer
            class="relative border-t border-white/5 py-8 text-center text-xs text-slate-500"
        >
            <p>
                All photos load live from the
                <a
                    href="https://images.nasa.gov"
                    target="_blank"
                    rel="noopener"
                    class="underline hover:text-slate-300"
                >
                    NASA Image and Video Library</a
                >. NASA does not endorse this project.
            </p>
            <p class="mt-1">
                IT110 Final Project · Laravel, Inertia, Vue and Tailwind
            </p>
        </footer>

        <Toaster theme="dark" />
    </div>
</template>
