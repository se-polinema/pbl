<template>
    <div class="min-h-screen bg-gray-50">
        <nav class="bg-white border-b border-gray-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
                <Link :href="route('showcase.home')" class="flex items-center gap-2 font-bold text-xl text-indigo-600">
                    PBL Showcase
                </Link>
                <div class="flex items-center gap-4">
                    <Link :href="route('showcase.browse')" class="text-gray-600 hover:text-indigo-600 text-sm font-medium">
                        Browse Proyek
                    </Link>
                    <template v-if="$page.props.auth?.user">
                        <Link :href="route('dashboard')" class="text-sm text-gray-600 hover:text-indigo-600">
                            Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="text-sm text-gray-600 hover:text-indigo-600">
                            Login
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <main>
            <slot />
        </main>

        <footer class="bg-white border-t border-gray-200 mt-16 py-8">
            <div class="max-w-7xl mx-auto px-4 text-center text-sm text-gray-500">
                &copy; {{ new Date().getFullYear() }} Jurusan Teknologi Informasi &mdash; Politeknik Negeri Malang
            </div>
        </footer>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
</script>
