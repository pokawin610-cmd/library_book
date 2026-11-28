import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'



const routes = [
  {
    path: '/',
    name: 'home',
    component: HomeView
  },
  {
    path: '/about',
    name: 'about',
    component: () => import(/* webpackChunkName: "about" */ '../views/AboutView.vue')
  },
  {
    path: '/add_customer',
    name: 'add_customer',
    component: () => import(/* webpackChunkName: "about" */ '../views/Add_Customer.vue')
  },
  {
    path: '/customer',
    name: 'customer',
    component: () => import(/* webpackChunkName: "about" */ '../views/Customer.vue')
  },
  {
    path: '/employee',
    name: 'employee',
    component: () => import(/* webpackChunkName: "about" */ '../views/Employee.vue')
  },
  {
    path: '/add_employee',
    name: 'add_employee',
    component: () => import(/* webpackChunkName: "about" */ '../views/Add_Employee.vue')
  },
  {
    path: '/customer_crud',
    name: 'customer_crud',
    component: () => import(/* webpackChunkName: "about" */ '../views/Customer_crud.vue')
  },
  {
    path: '/employee_crud',
    name: 'employee_crud',
    component: () => import(/* webpackChunkName: "about" */ '../views/Employee_crud.vue')
  },
  {
    path: '/login',
    name: 'login',
    component: () => import(/* webpackChunkName: "about" */ '../views/Login.vue')
  },
  {
    path: '/clogin',
    name: 'clogin',
    component: () => import(/* webpackChunkName: "about" */ '../views/C_Login.vue')
  },
  {
    path: '/book',
    name: 'book',
    component: () => import(/* webpackChunkName: "about" */ '../views/Book.vue')
  },
  {
    path: '/show_book',
    name: 'show_book',
    component: () => import(/* webpackChunkName: "about" */ '../views/Show_Book.vue')
  },
  {
    path: '/Myloan',
    name: 'Myloan',
    component: () => import(/* webpackChunkName: "about" */ '../views/MyLoans.vue')
  }
  ,
  {
    path: '/LoanManage',
    name: 'LoanManage',
    component: () => import(/* webpackChunkName: "about" */ '../views/LoanManage.vue')
  }
  
]

const router = createRouter({
  history: createWebHistory(process.env.BASE_URL),
  routes
})


// ตรวจสอบสิทธิ์ก่อนเปลี่ยนหน้า
router.beforeEach((to, from, next) => {

  // ตรวจสอบสถานะ Login จาก localStorage
  const isLoggedIn = localStorage.getItem('adminLogin') === 'true'

  // ถ้าหน้านั้นต้อง Login แต่ยังไม่ได้ Login
  if (to.meta.requiresAuth && !isLoggedIn) {
    next('/login')
  }

  // ถ้า Login แล้ว ไม่ต้องกลับไปหน้า Login
  else if (to.path === '/login' && isLoggedIn) {
    next('/')
  }

  // กรณีอื่น ๆ อนุญาตให้เข้าหน้าได้
  else {
    next()
  }
})

export default router
