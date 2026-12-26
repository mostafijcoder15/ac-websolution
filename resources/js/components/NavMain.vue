<script setup lang="ts">
import {
  SidebarGroup,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarMenuSub,
  SidebarMenuSubButton,
  SidebarMenuSubItem,
} from '@/components/ui/sidebar'
import { Link, usePage } from '@inertiajs/vue3'
import { type NavItem } from '@/types'
import { ChevronDown } from 'lucide-vue-next'
import { ref, onMounted, watch } from 'vue'

const props = defineProps<{
  items: NavItem[]
}>()

const page = usePage()
 


/**
 * Extract a plain pathname from any href value:
 *  - Wayfinder RouteDefinition object: { url: '/dashboard', method: 'get' }
 *  - Absolute URL string: 'http://localhost/dashboard'
 *  - Relative path string: '/dashboard'
 */
const toPath = (href: unknown): string => {
  const raw = (href && typeof href === 'object' && 'url' in href)
    ? (href as { url: string }).url
    : String(href ?? '')

  try {
    const url = new URL(raw, window.location.origin)
    return url.pathname.replace(/\/$/, '') || '/'
  } catch {
    return raw.replace(/\/$/, '') || '/'
  }
}

/** Current page path, no query string */
const currentPath = (): string => toPath(page.url.split('?')[0])

/** True when a single href matches the current page */
const matchesPath = (href: unknown): boolean => {
  const current = currentPath()
  const target  = toPath(href)
  if (target === '/') return current === '/'
  return current === target || current.startsWith(target + '/')
}

/**
 * True when item's href OR any of its matchPaths match the current page.
 * This keeps the sidebar item highlighted across all tab routes.
 */
const isActive = (item: NavItem): boolean => {
  if (item.exact) {
    return currentPath() === toPath(item.href)
  }
  if (matchesPath(item.href)) return true
  if (item.matchPaths?.length) {
    return item.matchPaths.some(p => {
      const current = currentPath()
      const target  = p.replace(/\/$/, '') || '/'
      if (target === '/') return current === '/'
      return current === target || current.startsWith(target + '/')
    })
  }
  return false
}

/** True when ANY child of a collapsible group is active */
const isGroupActive = (item: NavItem): boolean => {
  if (!item.children?.length) return false
  return item.children.some(child => isActive(child))
}

/** Track open/closed state per group */
const openGroups = ref<Record<string, boolean>>({})

/**
 * Auto-open groups whose child is currently active.
 * Called in onMounted — replaces the broken v-init directive.
 */
onMounted(() => {
  props.items.forEach(item => {
    if (item.children?.length && isGroupActive(item)) {
      openGroups.value[item.title] = true
    }
  })
})

const toggleGroup = (title: string) => {
  openGroups.value[title] = !openGroups.value[title]
}

watch(
  () => page.url,
  () => {
    props.items.forEach(item => {
      if (item.children?.length && isGroupActive(item)) {
        openGroups.value[item.title] = true
      }
    })
  },
  { immediate: true }
)
</script>

<template>
  <SidebarGroup class="px-2 py-0">
    <SidebarMenu>
      <template v-for="item in items" :key="item.title">

        <!-- ── Collapsible parent (has children) ── -->
        <SidebarMenuItem v-if="item.children?.length">
          <SidebarMenuButton
            :is-active="isGroupActive(item)"
            :tooltip="item.title"
            class="flex items-center gap-2 w-full cursor-pointer select-none"
            :class="isGroupActive(item)
              ? 'bg-white/20 text-white font-semibold'
              : 'text-white/80 hover:bg-white/10 hover:text-white'"
            @click="toggleGroup(item.title)"
          >
            <component :is="item.icon" class="h-5 w-5 shrink-0" />
            <span class="min-w-0 flex-1 truncate">{{ item.title }}</span>
            <ChevronDown
              class="h-4 w-4 shrink-0 transition-transform duration-200"
              :class="openGroups[item.title] ? 'rotate-180' : ''"
            />
          </SidebarMenuButton>

          <!-- Animated sub-menu -->
          <Transition
            enter-active-class="transition-all duration-200 ease-out overflow-hidden"
            enter-from-class="max-h-0 opacity-0"
            enter-to-class="max-h-96 opacity-100"
            leave-active-class="transition-all duration-150 ease-in overflow-hidden"
            leave-from-class="max-h-96 opacity-100"
            leave-to-class="max-h-0 opacity-0"
          >
            <SidebarMenuSub
              v-if="openGroups[item.title]"
              class="ml-4 border-l border-white/20 pl-2"
            >
              <SidebarMenuSubItem
                v-for="child in item.children"
                :key="child.title"
              >
                <SidebarMenuSubButton as-child :is-active="isActive(child)">
                  <Link
                    :href="child.href"
                    class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm transition-colors"
                    :class="isActive(child)
                      ? 'bg-white/20 text-white font-semibold'
                      : 'text-white/70 hover:bg-white/10 hover:text-white'"
                  >
                    <component :is="child.icon" class="h-4 w-4 shrink-0" />
                    <span class="truncate">{{ child.title }}</span>
                  </Link>
                </SidebarMenuSubButton>
              </SidebarMenuSubItem>
            </SidebarMenuSub>
          </Transition>
        </SidebarMenuItem>

        <!-- ── Regular flat item (no children) ── -->
        <SidebarMenuItem v-else>
          <SidebarMenuButton
            as-child
            :is-active="isActive(item)"
            :tooltip="item.title"
          >
            <Link
              :href="item.href"
              class="flex items-center gap-2 rounded-md px-2 py-1.5 transition-colors"
              :class="isActive(item)
                ? 'bg-white/20 text-white font-semibold'
                : 'text-white/80 hover:bg-white/10 hover:text-white'"
            >
              <component :is="item.icon" class="h-5 w-5 shrink-0" />
              <span class="truncate">{{ item.title }}</span>
            </Link>
          </SidebarMenuButton>
        </SidebarMenuItem>

      </template>
    </SidebarMenu>
  </SidebarGroup>
</template>



<!-- <script setup lang="ts">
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
</template> -->
