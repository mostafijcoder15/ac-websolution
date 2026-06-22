<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { Scale, BookText, TrendingUp, Calculator } from 'lucide-vue-next'

/**
 * Inertia page object
 */
const page = usePage()

/**
 * Service related tabs
 */
const tabs = [
    {
        label: 'Ledger Report',
        href: '/reports/ledger',
        icon: BookText,
        activeClass: 'bg-emerald-900 text-white border-emerald-600 shadow-md'
    },
    {
        label: 'Trial Balance',
        href: '/reports/trial-balance',
        icon: Scale,
        activeClass: 'bg-emerald-600 text-white border-emerald-600 shadow-md'
    },

    {
        label: 'Profit & Loss',
        href: '/reports/profit-loss',
        icon: TrendingUp,
        activeClass: 'bg-emerald-600 text-white border-emerald-600 shadow-md'
    },

    {
        label: 'Balance Sheet',
        href: '/reports/balance-sheet',
        icon: Calculator,
        activeClass: 'bg-emerald-600 text-white border-emerald-600 shadow-md'
    }


]

/**
 * Tab active detection — plain path comparison only,
 * no startsWith to avoid /bank matching /bank-branch.
 */
const isActive = (href: string): boolean => {
    const currentPath = page.url.split('?')[0].replace(/\/$/, '')
    const target = href.replace(/\/$/, '')
    return currentPath === target || currentPath.startsWith(target + '/')
}
</script>

<template>
  <div class="mb-6">
    <div class="flex flex-wrap gap-3">

      <Link
        v-for="tab in tabs"
        :key="tab.label"
        :href="tab.href"
        preserve-state
        class="flex items-center gap-3 px-6 py-3 rounded-xl text-sm font-semibold
               border transition-all duration-200"
        :class="
          isActive(tab.href)
            ? tab.activeClass
            : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100'
        "
      >
        <!-- Icon -->
        <component :is="tab.icon" class="w-5 h-5" />

        <!-- Label -->
        {{ tab.label }}
      </Link>

    </div>
  </div>
</template>
