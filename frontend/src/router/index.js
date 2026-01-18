import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'Login',
      component: () => import('../views/Login.vue'),
      meta: { requiresGuest: true },
    },
    {
      path: '/',
      component: () => import('../layouts/DashboardLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'Dashboard',
          component: () => import('../views/Dashboard.vue'),
        },
        {
          path: 'vehicles',
          name: 'Vehicles',
          component: () => import('../views/Vehicles.vue'),
        },
        {
          path: 'vehicles/:id',
          name: 'VehicleDetail',
          component: () => import('../views/VehicleDetail.vue'),
        },
        {
          path: 'trips',
          name: 'Trips',
          component: () => import('../views/Trips.vue'),
        },
        {
          path: 'trips/:id',
          name: 'TripDetail',
          component: () => import('../views/TripDetail.vue'),
        },
        {
          path: 'maintenance',
          name: 'Maintenance',
          component: () => import('../views/Maintenance.vue'),
        },
        {
          path: 'expenses',
          name: 'Expenses',
          component: () => import('../views/Expenses.vue'),
        },
        {
          path: 'fuel-logs',
          name: 'FuelLogs',
          component: () => import('../views/FuelLogs.vue'),
        },
        {
          path: 'reports',
          name: 'Reports',
          component: () => import('../views/Reports.vue'),
        },
        {
          path: 'documents',
          name: 'Documents',
          component: () => import('../views/Documents.vue'),
        },
        {
          path: 'activity-logs',
          name: 'ActivityLogs',
          component: () => import('../views/ActivityLogs.vue'),
        },
        {
          path: 'expiry-reports',
          name: 'ExpiryReports',
          component: () => import('../views/ExpiryReports.vue'),
        },
      ],
    },
  ],
})

router.beforeEach((to, from, next) => {
  const authStore = useAuthStore()

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    next('/login')
  } else if (to.meta.requiresGuest && authStore.isAuthenticated) {
    next('/')
  } else {
    next()
  }
})

export default router

