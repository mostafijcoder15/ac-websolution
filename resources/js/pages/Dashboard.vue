<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import PlaceholderPattern from '../components/PlaceholderPattern.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

// defineProps<{
//     //total_members:number
//     //total_active_members:number
//     //total_inactive_members:number

// }>()
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <div class="relative aspect-video overflow-hidden rounded-xl bg-green-800 shadow-md flex items-center justify-center">
                    <div class="text-center">
                        <h3 class="text-sm font-medium text-white tracking-wide uppercase">
                        Total Members
                        </h3>
                        <p class="mt-2 text-5xl font-extrabold text-white">
                         {{ '0' }}
                        </p>
                    </div>
                </div>
                <div class="relative aspect-video overflow-hidden rounded-xl bg-red-800 shadow-md flex items-center justify-center">
                    <div class="text-center">
                        <h3 class="text-sm font-medium text-white tracking-wide uppercase">
                         Active Members
                        </h3>
                        <p class="mt-2 text-5xl font-extrabold text-white">
                         {{ '0' }}
                        </p>
                    </div>
                </div>
                <div class="relative aspect-video overflow-hidden rounded-xl bg-sky-800 shadow-md flex items-center justify-center">
                    <div class="text-center">
                        <h3 class="text-sm font-medium text-white tracking-wide uppercase">
                        Inactive Members
                        </h3>
                        <p class="mt-2 text-5xl font-extrabold text-white">
                         {{ '0' }}
                        </p>
                    </div>
                </div>
            </div>
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-muted-foreground/40 md:min-h-min dark:border-sidebar-border">
                <PlaceholderPattern />
            </div>
        </div>
    </AppLayout>
</template>
