<!-- resources/js/Components/BalanceSheetSection.vue -->

<template>
  <div class="balance-sheet-section">
    <div v-for="item in items" :key="item.id" class="mb-1">
      <div
        class="flex justify-between items-center py-2 px-2 hover:bg-gray-50 dark:hover:bg-gray-700 rounded cursor-pointer balance-row"
        :style="{ marginLeft: `${level * 20}px` }"
        @click="toggleItem(item.id)"
      >
        <div class="flex items-center flex-1">
          <!-- Expand/Collapse Icon -->
          <button
            v-if="item.children && item.children.length"
            @click.stop="toggleItem(item.id)"
            class="mr-2 focus:outline-none0"
          >
            <svg
              :class="['w-4 h-4 text-gray-500 transition-transform duration-200', isExpanded(item.id) ? 'transform rotate-90' : '']"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
          </button>
          <span v-else class="w-6 mr-2"></span>

          <!-- Account Info -->
          <div class="flex-1">
            <span class="font-mono text-xs text-gray-500 mr-2">{{ item.account_code }}</span>
            <span :class="getAccountTypeClass(item.account_type)" class="text-sm">
              {{ item.account_name }}
            </span>
          </div>
        </div>

        <!-- Balance Amount -->
        <div class="flex items-center space-x-3">
          <span class="text-sm font-mono font-semibold" :class="getBalanceClass(item.balance)">
            {{ formatCurrency(Math.abs(item.balance)) }}
          </span>
          <span class="text-xs text-gray-400 w-8" :class="getBalanceDirection(item.balance)">
            {{ getBalanceDirectionText(item.balance, item.account_type) }}
          </span>
        </div>
      </div>

      <!-- Children Section - Only show if expanded -->
      <div v-if="item.has_children && isExpanded(item.id)" class="child-section">
        <BalanceSheetSection
          :items="item.children"
          :level="level + 1"
          :expanded-state="expandedState"
          @toggle-expand="handleToggleExpand"
        />
      </div>
    </div>
  </div>
</template>

<script setup>

const props = defineProps({
  items: {
    type: Array,
    required: true,
    default: () => []
  },
  level: {
    type: Number,
    default: 0
  },
  expandedState: {
    type: Object,
    default: () => ({})
  }
})

const emit = defineEmits(['toggle-expand'])

// FIXED: Use props.expandedState from parent instead of local Set
const isExpanded = (itemId) => {
  return props.expandedState[itemId] === true
}

const toggleItem = (itemId) => {
  emit('toggle-expand', itemId)
}

const handleToggleExpand = (itemId) => {
  emit('toggle-expand', itemId)
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  }).format(amount)
}

const getAccountTypeClass = (type) => {
  const classes = {
    'Asset': 'text-emerald-700 font-medium',
    'Liability': 'text-red-700 font-medium',
    'Equity': 'text-blue-700 font-medium',
    'Income': 'text-purple-700 font-medium',
    'Expense': 'text-orange-700 font-medium'
  }
  return classes[type] || 'text-gray-700'
}

const getBalanceClass = (balance) => {
  if (balance > 0) return 'text-emerald-600'
  if (balance < 0) return 'text-red-600'
  return 'text-gray-500'
}

const getBalanceDirection = (balance) => {
  if (balance > 0) return 'text-emerald-600'
  if (balance < 0) return 'text-red-600'
  return 'text-gray-400'
}

const getBalanceDirectionText = (balance, accountType) => {
  if (balance === 0) return ''

  // For Asset/Expense accounts: Positive = Debit, Negative = Credit
  // For Liability/Equity/Income: Positive = Credit, Negative = Debit
  const isDebitNormal = ['Asset', 'Expense'].includes(accountType)

  if (balance > 0) {
    return isDebitNormal ? 'Dr' : 'Cr'
  } else {
    return isDebitNormal ? 'Cr' : 'Dr'
  }
}
</script>

<style scoped>
.balance-row {
  transition: all 0.2s ease;
}

.child-section {
  animation: slideDown 0.2s ease-out;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
