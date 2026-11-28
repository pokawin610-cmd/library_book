<template>
  <div class="register-page">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-11 col-sm-9 col-md-7 col-lg-5 col-xl-4">

          <div class="reg-card">
            <!-- หัวการ์ด -->
            <div class="reg-head text-center">
              <div class="reg-icon">📚</div>
              <h3 class="fw-bold mb-1">สมัครสมาชิก</h3>
              <p class="mb-0 small">สมัครฟรี ยืมหนังสือที่ชอบได้ทันที</p>
            </div>

            <div class="reg-body">
              <form @submit.prevent="addData">
                <!-- ชื่อ / นามสกุล -->
                <div class="row g-2 mb-3">
                  <div class="col-6">
                    <label class="form-label small fw-semibold">ชื่อ</label>
                    <input v-model.trim="customer.firstName" class="form-control" placeholder="ชื่อ" required />
                  </div>
                  <div class="col-6">
                    <label class="form-label small fw-semibold">นามสกุล</label>
                    <input v-model.trim="customer.lastName" class="form-control" placeholder="นามสกุล" required />
                  </div>
                </div>

                <!-- เบอร์โทร -->
                <div class="mb-3">
                  <label class="form-label small fw-semibold">เบอร์โทร</label>
                  <div class="input-group">
                    <span class="input-group-text">📞</span>
                    <input
                      v-model.trim="customer.phone"
                      class="form-control"
                      placeholder="เช่น 0812345678"
                      inputmode="numeric"
                      pattern="[0-9]{9,10}"
                      title="กรอกตัวเลข 9-10 หลัก"
                      required
                    />
                  </div>
                </div>

                <!-- ชื่อผู้ใช้ -->
                <div class="mb-3">
                  <label class="form-label small fw-semibold">ชื่อผู้ใช้</label>
                  <div class="input-group">
                    <span class="input-group-text">👤</span>
                    <input
                      v-model.trim="customer.username"
                      class="form-control"
                      placeholder="ตั้งชื่อผู้ใช้สำหรับเข้าสู่ระบบ"
                      autocomplete="username"
                      required
                    />
                  </div>
                </div>

                <!-- รหัสผ่าน -->
                <div class="mb-4">
                  <label class="form-label small fw-semibold">รหัสผ่าน</label>
                  <div class="input-group">
                    <span class="input-group-text">🔒</span>
                    <input
                      :type="showPw ? 'text' : 'password'"
                      v-model="customer.password"
                      class="form-control"
                      placeholder="อย่างน้อย 4 ตัวอักษร"
                      minlength="4"
                      autocomplete="new-password"
                      required
                    />
                    <button type="button" class="btn btn-outline-secondary" @click="showPw = !showPw">
                      {{ showPw ? "ซ่อน" : "แสดง" }}
                    </button>
                  </div>
                </div>

                <!-- ปุ่ม -->
                <button type="submit" class="btn btn-main w-100 py-2 fw-semibold" :disabled="loading">
                  <span v-if="loading" class="spinner-border spinner-border-sm me-1"></span>
                  {{ loading ? "กำลังสมัคร..." : "สมัครสมาชิก" }}
                </button>
                <button type="reset" class="btn btn-link text-secondary w-100 mt-1" @click="resetAll">
                  ล้างข้อมูล
                </button>
              </form>

              <!-- ข้อความผลลัพธ์ -->
              <div v-if="message" class="alert mt-3 mb-0" :class="ok ? 'alert-success' : 'alert-danger'">
                {{ message }}
                <div v-if="ok" class="small mt-1">กำลังพาไปหน้าเข้าสู่ระบบ...</div>
              </div>

              <p class="text-center small text-muted mt-4 mb-0">
                มีบัญชีอยู่แล้ว?
                <router-link to="/clogin" class="fw-semibold">เข้าสู่ระบบ</router-link>
              </p>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: "AddCustomer",
  data() {
    return {
      customer: {
        firstName: "",
        lastName: "",
        phone: "",
        username: "",
        password: ""
      },
      message: "",
      ok: false,
      loading: false,
      showPw: false
    };
  },
  methods: {
    async addData() {
      this.loading = true;
      this.message = "";
      try {
        const res = await fetch("http://localhost/library_book/php_api/add_customer.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(this.customer)
        });
        const data = await res.json();
        this.message = data.message;
        this.ok = !!data.success;

        if (data.success) {
          // เคลียร์ฟอร์ม แล้วพาไปหน้า login ลูกค้า
          this.resetAll();
          setTimeout(() => this.$router.push("/clogin"), 1500);
        }
      } catch (err) {
        this.ok = false;
        this.message = "เกิดข้อผิดพลาด: " + err.message;
      } finally {
        this.loading = false;
      }
    },
    resetAll() {
      this.customer = { firstName: "", lastName: "", phone: "", username: "", password: "" };
      this.showPw = false;
    }
  }
};
</script>

<style scoped>
.register-page {
  --main: #4f46e5;
  --main-dark: #3730a3;
  min-height: calc(100vh - 56px);
  padding: 40px 0;
  background: linear-gradient(135deg, #eef2ff, #f5f3ff 60%, #fdf4ff);
}

.reg-card {
  background: #fff;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 12px 36px rgba(79, 70, 229, 0.18);
}

.reg-head {
  background: linear-gradient(135deg, var(--main-dark), var(--main) 60%, #7c3aed);
  color: #fff;
  padding: 28px 20px 22px;
}
.reg-icon {
  font-size: 2.8rem;
  line-height: 1;
  margin-bottom: 8px;
}

.reg-body {
  padding: 26px 28px 28px;
}

.form-control:focus {
  border-color: var(--main);
  box-shadow: 0 0 0 0.2rem rgba(79, 70, 229, 0.15);
}
.input-group-text {
  background: #f5f6fb;
}

.btn-main {
  background: var(--main);
  border: none;
  color: #fff;
  border-radius: 10px;
  transition: transform 0.15s, box-shadow 0.15s, background 0.15s;
}
.btn-main:hover:not(:disabled) {
  background: var(--main-dark);
  color: #fff;
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(79, 70, 229, 0.3);
}
</style>