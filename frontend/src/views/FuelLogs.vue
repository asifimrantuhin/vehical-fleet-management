<template>
  <div>
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Fuel Logs</h1>
    <div class="bg-white rounded-lg shadow overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vehicle</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity (L)</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cost/Liter</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Cost</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Odometer</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="log in fuelLogs" :key="log.id">
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ formatDate(log.fuel_date) }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ log.vehicle?.registration_number }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ log.quantity_liters }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              ${{ log.cost_per_liter }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
              ${{ log.total_cost }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ log.odometer_reading }} km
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

const fuelLogs = ref([])

onMounted(() => {
  fetchFuelLogs()
})

async function fetchFuelLogs() {
  try {
    const response = await api.get('/fuel-logs')
    fuelLogs.value = response.data.data || response.data
  } catch (error) {
    console.error('Error fetching fuel logs:', error)
  }
}

function formatDate(date) {
  return new Date(date).toLocaleDateString()
}
</script>

