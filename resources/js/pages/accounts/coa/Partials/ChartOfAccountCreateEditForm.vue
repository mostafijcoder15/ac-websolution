<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch, computed } from 'vue'
import Treeselect from '@zanmato/vue3-treeselect'

const emit = defineEmits(['success','close'])

const props = defineProps({
    account: {
        type: Object,
        default: null
    },
    parents: {
        type: Array,
        default: () => []
    },
    isEdit: {
        type: Boolean,
        default: false
    }
})


/* -----------------------------
   Build Tree From Flat List
--------------------------------*/
function buildTree(list) {
    const map = {}
    const roots = []

    // First pass
    list.forEach(item => {
        map[item.id] = {
            id: item.id,
            label: item.name,
            parent_id: item.parent_id,
            children: []
        }
    })

    // Second pass
    list.forEach(item => {
        if (item.parent_id && map[item.parent_id]) {
            map[item.parent_id].children.push(map[item.id])
        } else {
            roots.push(map[item.id])
        }
    })

    // 🔥 Remove empty children arrays
    function cleanEmptyChildren(nodes) {
        nodes.forEach(node => {
            if (node.children.length === 0) {
                delete node.children
            } else {
                cleanEmptyChildren(node.children)
            }
        })
    }

    cleanEmptyChildren(roots)

    return roots
}

const treeOptions = computed(() => {
    if (!props.parents) return []
    return buildTree(props.parents)
})


const form = useForm({
    account_code: '',
    account_name: '',
    account_type: '',
    account_category: '',
    parent_id: null,
    opening_balance: 0,
    is_active: 1
})

const categoryOptions = computed(() => {
    if (form.account_type === 'Income') {
        return ['Revenue', 'Other']
    }

    if (form.account_type === 'Expense') {
        return ['COGS', 'Operating Expense', 'Other']
    }

    return ['Other']
})

/* -----------------------------
   Watch Edit Mode
--------------------------------*/
watch(() => props.account, (acc) => {
    if(acc){
        form.account_code = acc.account_code
        form.account_name = acc.account_name
        form.account_type = acc.account_type
        form.account_category = acc.account_category ?? ''
        form.parent_id = acc.parent_id ?? null
        form.opening_balance = acc.opening_balance
        form.is_active = acc.is_active


    } else {
        form.reset({
            parent_id: null
        })
    }
},{ immediate:true })

watch(() => form.account_type, (type) => {

    if (type === 'Income') {
        form.account_category = 'Revenue'
    }

    else if (type === 'Expense') {
        form.account_category = 'Operating Expense'
    }

    else {
        form.account_category = ''
    }
})



function submit(){
    if(props.isEdit){
        form.put(`/chart-of-accounts/update/${props.account.id}`,{
            onSuccess: () => {
                emit('success')
                emit('close')
            }
        })
    }else{
        form.post('/chart-of-accounts/store',{
            onSuccess: () => {
                emit('success')
                emit('close')
            }
        })
    }
}

function closeModal() {
  emit('close') // parent modal বন্ধ করবে
}
</script>

<template>
    <form @submit.prevent="submit" class="space-y-6">

        <!-- Basic Info -->
        <div class="grid grid-cols-2 gap-4">

            <!-- Account Code -->
            <div>
                <label class="font-medium text-gray-700">
                    Account Code <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.account_code"
                    type="text"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                    required
                    placeholder="Account Code"
                />
            </div>

            <!-- Account Name -->
            <div>
                <label class="font-medium text-gray-700">
                    Account Name <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.account_name"
                    type="text"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                    required
                    placeholder="Account Name"
                />
            </div>

            <!-- Account Type -->
            <div>
                <label class="font-medium text-gray-700">Account Type <span class="text-red-500">*</span></label>
                <select
                    v-model="form.account_type" 
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                >
                    <option value="">Select Type</option>
                    <option value="Asset">Asset</option>
                    <option value="Liability">Liability</option>
                    <option value="Equity">Equity</option>
                    <option value="Income">Income</option>
                    <option value="Expense">Expense</option>
                </select>
            </div>
            <!-- Parent Account -->
            <div>
                <label class="font-medium text-gray-700">Parent Account</label>
                <!-- Search -->
                 <Treeselect
                    v-model="form.parent_id"
                    :options="treeOptions"
                    :searchable="true"
                    :clearable="true"
                    placeholder="Select Parent Account"
                    class="text-gray-900"
                />
            </div>

        </div>

        <!-- Financial Info -->
        <div class="grid grid-cols-2 gap-4">

            <!-- Account Category -->
            <div>
                <label class="font-medium text-gray-700">Account Category <span class="text-red-500">*</span></label>

                <select
                    v-model="form.account_category"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900"
                >
                    <option value="">Select Category</option>

                    <option
                        v-for="cat in categoryOptions"
                        :key="cat"
                        :value="cat"
                    >
                        {{ cat }}
                    </option>
                </select>
            </div>

            <!-- Opening Balance -->
            <div>
                <label class="font-medium text-gray-700">Opening Balance</label>
                <input
                    v-model="form.opening_balance"
                    type="number"
                    step="0.01"
                    min="0"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                    placeholder="0"
                />
            </div>

            <!-- Status -->
            <div>
                <label class="font-medium text-gray-700">Status<span class="text-red-500">*</span></label>
                <select
                    v-model="form.is_active"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                >
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>
        </div>
        <!-- Buttons -->
        <div class="flex justify-end gap-3">
            <button
                type="submit"
                class="rounded-lg bg-blue-900 px-4 py-2 text-white"
                :disabled="form.processing"
            >
                {{ isEdit ? 'Update Account' : 'Create Account' }}
            </button>

            <button
                type="button"
                @click="closeModal"
                class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-100"
            >
                Cancel
            </button>
        </div>
    </form>
</template>
