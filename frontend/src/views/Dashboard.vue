<template>
  <div>
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Dashboard</h1>
    <ErrorMessage v-if="error" :message="error" />

    <LoadingSpinner v-if="loading" />

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">Total Vehicles</p>
            <p class="text-2xl font-bold text-gray-800 mt-2">{{ stats.total_vehicles }}</p>
          </div>
          <div class="p-3 bg-blue-100 rounded-full">
            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">Active Vehicles</p>
            <p class="text-2xl font-bold text-gray-800 mt-2">{{ stats.active_vehicles }}</p>
          </div>
          <div class="p-3 bg-green-100 rounded-full">
            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">Total Trips</p>
            <p class="text-2xl font-bold text-gray-800 mt-2">{{ stats.total_trips }}</p>
          </div>
          <div class="p-3 bg-purple-100 rounded-full">
            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
            </svg>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">Total Expenses</p>
            <p class="text-2xl font-bold text-gray-800 mt-2">${{ formatCurrency(stats.total_expenses) }}</p>
          </div>
          <div class="p-3 bg-red-100 rounded-full">
            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Recent Trips</h2>
        <div v-if="recentTrips.length === 0" class="text-gray-500 text-center py-8">
          No trips found
        </div>
        <div v-else class="space-y-4">
          <div
            v-for="trip in recentTrips"
            :key="trip.id"
            class="border-b pb-4 last:border-0 last:pb-0"
          >
            <div class="flex justify-between items-start">
              <div>
                <p class="font-medium text-gray-800">{{ trip.trip_number }}</p>
                <p class="text-sm text-gray-600">{{ trip.origin_address }} → {{ trip.destination_address }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ formatDate(trip.trip_date) }}</p>
              </div>
              <span
                class="px-2 py-1 text-xs font-medium rounded"
                :class="getStatusClass(trip.status)"
              >
                {{ trip.status }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Vehicle Status</h2>
        <div class="space-y-4">
          <div class="flex justify-between items-center">
            <span class="text-gray-600">Active</span>
            <span class="font-bold text-green-600">{{ stats.active_vehicles }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-gray-600">Maintenance</span>
            <span class="font-bold text-yellow-600">{{ stats.total_vehicles - stats.active_vehicles }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../services/api'
import LoadingSpinner from '../components/LoadingSpinner.vue'
import ErrorMessage from '../components/ErrorMessage.vue'

const stats = ref({
  total_vehicles: 0,
  active_vehicles: 0,
  total_trips: 0,
  total_expenses: 0,
})

const recentTrips = ref([])
const loading = ref(true)
const error = ref('')

onMounted(async () => {
  await fetchDashboardData()
})

async function fetchDashboardData() {
  try {
    loading.value = true
    error.value = ''
    const [statsResponse, tripsResponse] = await Promise.all([
      api.get('/reports/dashboard'),
      api.get('/trips?per_page=5'),
    ])

    stats.value = statsResponse.data.data || statsResponse.data
    recentTrips.value = tripsResponse.data.data || []
  } catch (err) {
    console.error('Error fetching dashboard data:', err)
    error.value = err.response?.data?.message || 'Failed to load dashboard data'
  } finally {
    loading.value = false
  }
}

function formatCurrency(value) {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value)
}

function formatDate(date) {
  return new Date(date).toLocaleDateString()
}

function getStatusClass(status) {
  const classes = {
    scheduled: 'bg-blue-100 text-blue-800',
    in_progress: 'bg-yellow-100 text-yellow-800',
    completed: 'bg-green-100 text-green-800',
    cancelled: 'bg-red-100 text-red-800',
  }
  return classes[status] || 'bg-gray-100 text-gray-800'
}
</script>

