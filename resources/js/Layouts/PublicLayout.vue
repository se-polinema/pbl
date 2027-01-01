<template>
    <div class="min-h-screen bg-canvas">
        <nav class="bg-surface border-b border-border sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
                <Link :href="route('showcase.home')" class="flex items-center gap-2 font-bold text-xl text-accent">
                    PBL Showcase
                </Link>
                <div class="flex items-center gap-4">
                    <Link :href="route('showcase.browse')" class="text-muted hover:text-accent-hover text-sm font-medium">
                        Browse Proyek
                    </Link>
                    <template v-if="$page.props.auth?.user">
                        <Link :href="route('dashboard')" class="text-sm text-muted hover:text-accent-hover">
                            Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="text-sm text-muted hover:text-accent-hover">
                            Login
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <main>
            <slot />
        </main>

        <footer class="bg-surface border-t border-border mt-16 py-8">
            <div class="max-w-7xl mx-auto px-4 text-center text-sm text-muted">
                &copy; {{ new Date().getFullYear() }} Jurusan Teknologi Informasi &mdash; Politeknik Negeri Malang
            </div>
        </footer>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
</script>
