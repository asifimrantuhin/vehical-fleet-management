<template>
  <div>
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Activity Logs</h1>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Action</label>
          <select v-model="filters.action" @change="fetchLogs" class="w-full border border-gray-300 rounded-md px-3 py-2">
            <option value="">All Actions</option>
            <option value="created">Created</option>
            <option value="updated">Updated</option>
            <option value="deleted">Deleted</option>
            <option value="viewed">Viewed</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Model Type</label>
          <select v-model="filters.model_type" @change="fetchLogs" class="w-full border border-gray-300 rounded-md px-3 py-2">
            <option value="">All Types</option>
            <option value="App\\Models\\Vehicle">Vehicle</option>
            <option value="App\\Models\\Trip">Trip</option>
            <option value="App\\Models\\Maintenance">Maintenance</option>
            <option value="App\\Models\\Expense">Expense</option>
            <option value="App\\Models\\FuelLog">Fuel Log</option>
            <option value="App\\Models\\User">User</option>
            <option value="App\\Models\\Document">Document</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Date From</label>
          <input
            v-model="filters.date_from"
            type="date"
            @change="fetchLogs"
            class="w-full border border-gray-300 rounded-md px-3 py-2"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Date To</label>
          <input
            v-model="filters.date_to"
            type="date"
            @change="fetchLogs"
            class="w-full border border-gray-300 rounded-md px-3 py-2"
          />
        </div>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <ErrorMessage v-if="error" :message="error" />

    <!-- Activity Logs List -->
    <div v-else class="bg-white rounded-lg shadow overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Model</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">IP Address</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="log in logs" :key="log.id">
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
              {{ log.user?.name || 'System' }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span
                class="px-2 py-1 text-xs font-medium rounded-full"
                :class="getActionClass(log.action)"
              >
                {{ log.action }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ getModelName(log.model_type) }}
            </td>
            <td class="px-6 py-4 text-sm text-gray-500">
              {{ log.description }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ formatDateTime(log.created_at) }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ log.ip_address }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../services/api'
import LoadingSpinner from '../components/LoadingSpinner.vue'
import ErrorMessage from '../components/ErrorMessage.vue'

const logs = ref([])
const loading = ref(true)
const error = ref('')
const filters = ref({
  action: '',
  model_type: '',
  date_from: '',
  date_to: '',
})

onMounted(() => {
  fetchLogs()
})

async function fetchLogs() {
  try {
    loading.value = true
    error.value = ''
    const params = new URLSearchParams()
    
    if (filters.value.action) params.append('action', filters.value.action)
    if (filters.value.model_type) params.append('model_type', filters.value.model_type)
    if (filters.value.date_from) params.append('date_from', filters.value.date_from)
    if (filters.value.date_to) params.append('date_to', filters.value.date_to)

    const response = await api.get(`/activity-logs?${params.toString()}`)
    logs.value = response.data.data || []
  } catch (err) {
    console.error('Error fetching activity logs:', err)
    error.value = err.response?.data?.message || 'Failed to load activity logs'
  } finally {
    loading.value = false
  }
}

function getActionClass(action) {
  const classes = {
    created: 'bg-green-100 text-green-800',
    updated: 'bg-blue-100 text-blue-800',
    deleted: 'bg-red-100 text-red-800',
    viewed: 'bg-gray-100 text-gray-800',
  }
  return classes[action] || 'bg-gray-100 text-gray-800'
}

function getModelName(modelType) {
  const parts = modelType.split('\\')
  return parts[parts.length - 1]
}

function formatDateTime(dateTime) {
  return new Date(dateTime).toLocaleString()
}
</script>

