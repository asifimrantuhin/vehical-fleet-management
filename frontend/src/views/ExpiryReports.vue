<template>
  <div>
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Expiry Reports</h1>

    <!-- Tabs -->
    <div class="border-b border-gray-200 mb-6">
      <nav class="-mb-px flex space-x-8">
        <button
          @click="activeTab = 'documents'"
          :class="activeTab === 'documents' ? 'border-primary-500 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
          class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm"
        >
          Documents
        </button>
        <button
          @click="activeTab = 'licenses'"
          :class="activeTab === 'licenses' ? 'border-primary-500 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
          class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm"
        >
          Licenses
        </button>
        <button
          @click="activeTab = 'insurance'"
          :class="activeTab === 'insurance' ? 'border-primary-500 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
          class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm"
        >
          Insurance
        </button>
      </nav>
    </div>

    <!-- Documents Tab -->
    <div v-if="activeTab === 'documents'" class="space-y-6">
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold mb-4">Expiring Documents</h2>
        <LoadingSpinner v-if="loadingDocuments" />
        <div v-else>
          <div v-if="documentReport.expiring && documentReport.expiring.length === 0" class="text-gray-500 text-center py-8">
            No expiring documents
          </div>
          <table v-else class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Until Expiry</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="doc in documentReport.expiring" :key="doc.id">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ doc.title }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ doc.category }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDate(doc.expiry_date) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ doc.days_until_expiry }} days</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold mb-4 text-red-600">Expired Documents</h2>
        <div v-if="documentReport.expired && documentReport.expired.length === 0" class="text-gray-500 text-center py-8">
          No expired documents
        </div>
        <table v-else class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Expired</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="doc in documentReport.expired" :key="doc.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ doc.title }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ doc.category }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDate(doc.expiry_date) }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600">{{ doc.days_expired }} days</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Licenses Tab -->
    <div v-if="activeTab === 'licenses'" class="space-y-6">
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold mb-4">Expiring Licenses</h2>
        <LoadingSpinner v-if="loadingLicenses" />
        <div v-else>
          <div v-if="licenseReport.expiring && licenseReport.expiring.length === 0" class="text-gray-500 text-center py-8">
            No expiring licenses
          </div>
          <table v-else class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Driver</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">License Number</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Until Expiry</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="license in licenseReport.expiring" :key="license.id">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ license.name }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ license.license_number }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDate(license.expiry_date) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ license.days_until_expiry }} days</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold mb-4 text-red-600">Expired Licenses</h2>
        <div v-if="licenseReport.expired && licenseReport.expired.length === 0" class="text-gray-500 text-center py-8">
          No expired licenses
        </div>
        <table v-else class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Driver</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">License Number</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Expired</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="license in licenseReport.expired" :key="license.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ license.name }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ license.license_number }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDate(license.expiry_date) }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600">{{ license.days_expired }} days</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Insurance Tab -->
    <div v-if="activeTab === 'insurance'" class="space-y-6">
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold mb-4">Expiring Insurance</h2>
        <LoadingSpinner v-if="loadingInsurance" />
        <div v-else>
          <div v-if="insuranceReport.expiring && insuranceReport.expiring.length === 0" class="text-gray-500 text-center py-8">
            No expiring insurance
          </div>
          <table v-else class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vehicle</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Make & Model</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Until Expiry</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="vehicle in insuranceReport.expiring" :key="vehicle.id">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ vehicle.registration_number }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ vehicle.make }} {{ vehicle.model }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDate(vehicle.expiry_date) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ vehicle.days_until_expiry }} days</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-xl font-bold mb-4 text-red-600">Expired Insurance</h2>
        <div v-if="insuranceReport.expired && insuranceReport.expired.length === 0" class="text-gray-500 text-center py-8">
          No expired insurance
        </div>
        <table v-else class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vehicle</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Make & Model</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Expired</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="vehicle in insuranceReport.expired" :key="vehicle.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ vehicle.registration_number }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ vehicle.make }} {{ vehicle.model }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDate(vehicle.expiry_date) }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600">{{ vehicle.days_expired }} days</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import api from '../services/api'
import LoadingSpinner from '../components/LoadingSpinner.vue'

const activeTab = ref('documents')
const documentReport = ref({ expiring: [], expired: [] })
const licenseReport = ref({ expiring: [], expired: [] })
const insuranceReport = ref({ expiring: [], expired: [] })
const loadingDocuments = ref(false)
const loadingLicenses = ref(false)
const loadingInsurance = ref(false)

onMounted(() => {
  fetchDocumentReport()
})

watch(activeTab, (newTab) => {
  if (newTab === 'documents') {
    fetchDocumentReport()
  } else if (newTab === 'licenses') {
    fetchLicenseReport()
  } else if (newTab === 'insurance') {
    fetchInsuranceReport()
  }
})

async function fetchDocumentReport() {
  try {
    loadingDocuments.value = true
    const response = await api.get('/reports/expiry/documents?days=30')
    documentReport.value = response.data.data || { expiring: [], expired: [] }
  } catch (err) {
    console.error('Error fetching document report:', err)
  } finally {
    loadingDocuments.value = false
  }
}

async function fetchLicenseReport() {
  try {
    loadingLicenses.value = true
    const response = await api.get('/reports/expiry/licenses?days=30')
    licenseReport.value = response.data.data || { expiring: [], expired: [] }
  } catch (err) {
    console.error('Error fetching license report:', err)
  } finally {
    loadingLicenses.value = false
  }
}

async function fetchInsuranceReport() {
  try {
    loadingInsurance.value = true
    const response = await api.get('/reports/expiry/insurance?days=30')
    insuranceReport.value = response.data.data || { expiring: [], expired: [] }
  } catch (err) {
    console.error('Error fetching insurance report:', err)
  } finally {
    loadingInsurance.value = false
  }
}

function formatDate(date) {
  return new Date(date).toLocaleDateString()
}
</script>

