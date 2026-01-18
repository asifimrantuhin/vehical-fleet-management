<template>
  <div>
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Reports</h1>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-bold mb-4">Total Expenses</h3>
        <p class="text-3xl font-bold text-primary-600">${{ formatCurrency(stats.total_expenses) }}</p>
      </div>
      <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-bold mb-4">Fuel Expenses</h3>
        <p class="text-3xl font-bold text-red-600">${{ formatCurrency(stats.fuel_expenses) }}</p>
      </div>
      <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-bold mb-4">Maintenance Expenses</h3>
        <p class="text-3xl font-bold text-yellow-600">${{ formatCurrency(stats.maintenance_expenses) }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../services/api'

const stats = ref({
  total_expenses: 0,
  fuel_expenses: 0,
  maintenance_expenses: 0,
})

onMounted(() => {
  fetchReports()
})

async function fetchReports() {
  try {
    const response = await api.get('/reports/dashboard')
    stats.value = response.data
  } catch (error) {
    console.error('Error fetching reports:', error)
  }
}

function formatCurrency(value) {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value)
}
</script>

