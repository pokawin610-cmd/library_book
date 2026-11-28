<template>
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
      <router-link class="navbar-brand fw-bold" to="/">BOOK LIBRARY</router-link>
      <button
        class="navbar-toggler"
        type="button"
        data-bs-toggle="collapse"
        data-bs-target="#navbarNav"
      >
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-lg-center">

          <!-- ================= ทุกคนเห็น ================= -->
          <li class="nav-item">
            <router-link class="nav-link" to="/">Home</router-link>
          </li>

          <!-- ================= เมนูจัดการ (พนักงานเท่านั้น) ================= -->
          <template v-if="isAdmin">
            <li class="nav-item">
              <router-link class="nav-link" to="/employee">Employee</router-link>
            </li>
            <li class="nav-item">
              <router-link class="nav-link" to="/customer_crud">Customer</router-link>
            </li>
          </template>

          <!-- ================= BOOK (ทุกคนเห็น / Product เฉพาะพนักงาน) ================= -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button"
               data-bs-toggle="dropdown" aria-expanded="false">
              BOOK
            </a>
            <ul class="dropdown-menu">
              <li><router-link class="dropdown-item" to="/show_book">Show Book</router-link></li>
              <li><router-link class="dropdown-item" to="/Myloan">MyLoans</router-link></li>
              <li v-if="isAdmin"><router-link class="dropdown-item" to="/book">Book</router-link></li>
              <li v-if="isAdmin"><router-link class="dropdown-item" to="/LoanManage">Loan Manage</router-link></li>
            </ul>
          </li>

          <!-- ================= Employee (พนักงานเท่านั้น) ================= -->
          <li class="nav-item dropdown" v-if="isAdmin">
            <a class="nav-link dropdown-toggle" href="#" role="button"
               data-bs-toggle="dropdown" aria-expanded="false">
              Employee
            </a>
            <ul class="dropdown-menu">
              <li><router-link class="dropdown-item" to="/employee_crud">employee</router-link></li>
              <li><a class="dropdown-item" href="/add_employee">Register</a></li>
            </ul>
          </li>

          <!-- ================= ยังไม่ Login ================= -->
          <template v-if="!isLoggedIn">
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" role="button"
                 data-bs-toggle="dropdown" aria-expanded="false">
                Customer
              </a>
              <ul class="dropdown-menu">
                <li><router-link class="dropdown-item" to="/add_customer">Register</router-link></li>
                <li><router-link class="dropdown-item" to="/clogin">Login</router-link></li>
              </ul>
            </li>
            <li class="nav-item">
              <router-link class="nav-link" to="/login">Employee Login</router-link>
            </li>
          </template>

          <!-- About (ลูกค้าที่ Login แล้วไม่ต้องเห็น) -->
          <li class="nav-item" v-if="!isCustomer">
            <router-link class="nav-link" to="/about">About</router-link>
          </li>

        </ul>

        <!-- ================= ข้อมูลผู้ใช้ (Login แล้ว) ================= -->
        <div class="d-flex align-items-center ms-lg-3 mt-2 mt-lg-0" v-if="isLoggedIn">
          <span class="text-white me-3">
            <i class="bi bi-person-circle"></i>
            {{ userName }}
            <span class="badge ms-1" :class="isAdmin ? 'bg-warning text-dark' : 'bg-info text-dark'">
              {{ isAdmin ? "พนักงาน" : "สมาชิก" }}
            </span>
          </span>

          <button @click="logout" class="btn btn-danger btn-sm">
            <i class="bi bi-box-arrow-right"></i>
            Logout
          </button>
        </div>
      </div>
    </div>
  </nav>
</template>

<script>
export default {
  name: "Navbar",

  data() {
    return {
      role: "",      // "" (ยังไม่ login) | "admin" | "customer"
      userName: ""
    };
  },

  computed: {
    isLoggedIn() { return this.role !== ""; },
    isAdmin()    { return this.role === "admin"; },
    isCustomer() { return this.role === "customer"; }
  },

  mounted() {
    this.checkLogin();
  },

  methods: {
    // ตรวจสอบสถานะ Login และบทบาท
    checkLogin() {
      if (
        localStorage.getItem("role") === "customer" &&
        localStorage.getItem("customerLogin") === "true"
      ) {
        this.role = "customer";
      } else if (localStorage.getItem("adminLogin") === "true") {
        this.role = "admin";
      } else {
        this.role = "";
      }

      if (this.role) {
        try {
          const userData = localStorage.getItem("user");
          const user = userData ? JSON.parse(userData) : null;
          this.userName =
            user?.name || user?.username || (this.role === "admin" ? "Admin" : "Customer");
        } catch (error) {
          this.userName = this.role === "admin" ? "Admin" : "Customer";
        }
      } else {
        this.userName = "";
      }
    },

    // ออกจากระบบ
    logout() {
      const wasCustomer = this.isCustomer;

      localStorage.removeItem("adminLogin");
      localStorage.removeItem("customerLogin");
      localStorage.removeItem("role");
      localStorage.removeItem("user");

      this.role = "";
      this.userName = "";

      // ลูกค้ากลับหน้า login ลูกค้า / พนักงานกลับหน้า login พนักงาน
      this.$router.push(wasCustomer ? "/clogin" : "/login");
    }
  },

  // ตรวจสอบสถานะใหม่เมื่อเปลี่ยนหน้า
  watch: {
    "$route"() {
      this.checkLogin();
    }
  }
};
</script>