<script setup lang="ts">
import {
  SidebarGroup,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar'
import { Link, usePage } from '@inertiajs/vue3'
import { type NavItem } from '@/types'

defineProps<{
  items: NavItem[]
}>()

const page = usePage()

// Normalize URLs safely to remove trailing slash
// const normalize = (url: unknown) => String(url ?? '').replace(/\/$/, '')

// // Check if the menu item is active
// const isActive = (href: unknown) => {
//   const currentPath = normalize(page.url.split('?')[0])
//   return currentPath === normalize(href)
// }

const isActive = (href: string): boolean => {
  const currentPath = page.url.split('?')[0]

  return (
    currentPath === href ||
    currentPath.startsWith(href + '/')
  )
}
</script>

<template>
  <SidebarGroup class="px-2 py-0">
    <SidebarMenu>
      <SidebarMenuItem v-for="item in items" :key="item.title">
        <SidebarMenuButton
          as-child
          :is-active="isActive(item.href)"
          :tooltip="item.title"
        >
          <Link class="flex items-center gap-2" :href="item.href" :is-active="isActive(item.href)">
            <component :is="item.icon" class="h-5 w-5" />
            <span>{{ item.title }}</span>
          </Link>
        </SidebarMenuButton>
      </SidebarMenuItem>
    </SidebarMenu>
  </SidebarGroup>
</template>
