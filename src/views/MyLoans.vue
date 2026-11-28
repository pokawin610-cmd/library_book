<template>
  <div class="container py-4">
    <h2 class="fw-bold mb-1">📖 ประวัติการยืมของฉัน</h2>
    <p class="text-muted">ดูสถานะการยืม และส่งคำขอขยายเวลาได้ที่นี่ (พนักงานจะเป็นผู้อนุมัติ)</p>

    <div v-if="loading" class="text-center py-5">
      <div class="spinner-border text-primary"></div>
    </div>
    <div v-if="error" class="alert alert-danger">{{ error }}</div>
    <div v-if="!loading && !error && loans.length === 0" class="text-center text-muted py-5">
      ยังไม่เคยยืมหนังสือ
    </div>

    <div class="row g-3">
      <div v-for="l in loans" :key="l.loan_id" class="col-12">
        <div class="card shadow-sm loan-card">
          <div class="card-body d-flex flex-wrap gap-3 align-items-center">
            <img v-if="l.image" :src="imgUrl + l.image" class="thumb" @error="$event.target.style.display = 'none'" />

            <div class="flex-grow-1">
              <h5 class="fw-bold mb-1">{{ l.title }}</h5>
              <div class="text-muted small mb-1">โดย {{ l.author }}</div>
              <div class="small">
                ยืมเมื่อ: <b>{{ fmt(l.borrow_date) }}</b> &nbsp;|&nbsp;
                กำหนดคืน: <b :class="isOverdue(l) ? 'text-danger' : ''">{{ fmt(l.due_date) }}</b>
                <span v-if="l.return_date"> &nbsp;|&nbsp; คืนเมื่อ: <b>{{ fmt(l.return_date) }}</b></span>
              </div>

              <span v-if="l.status === 'returned'" class="badge bg-secondary mt-2">คืนแล้ว</span>
              <span v-else-if="isOverdue(l)" class="badge bg-danger mt-2">เกินกำหนด</span>
              <span v-else class="badge bg-success mt-2">กำลังยืม</span>

              <!-- สถานะคำขอล่าสุด -->
              <div v-if="l.request_id" class="small mt-2">
                คำขอขยายเวลาล่าสุด ({{ l.req_days }} วัน):
                <span v-if="l.req_status === 'pending'" class="badge bg-warning text-dark">รออนุมัติ</span>
                <span v-else-if="l.req_status === 'approved'" class="badge bg-success">อนุมัติแล้ว</span>
                <span v-else class="badge bg-danger">ไม่อนุมัติ</span>
              </div>
            </div>

            <!-- ส่งคำขอขยายเวลา (เฉพาะที่ยังไม่คืน และไม่มีคำขอค้าง) -->
            <div v-if="l.status === 'borrowed' && l.req_status !== 'pending'" class="ext-box">
              <label class="form-label small mb-1">ขอขยายเวลาเพิ่ม</label>
              <div class="input-group input-group-sm">
                <select v-model.number="extDays[l.loan_id]" class="form-select">
                  <option :value="3">3 วัน</option>
                  <option :value="7">7 วัน</option>
                  <option :value="14">14 วัน</option>
                </select>
                <button class="btn btn-outline-primary" @click="sendRequest(l)">ส่งคำขอ</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
const API_LOAN = "http://localhost/library_book/php_api/api_loan.php";

export default {
  name: "MyLoans",
  data() {
    return {
      imgUrl: "http://localhost/library_book/php_api/uploads/",
      loans: [],
      extDays: {}, // เก็บจำนวนวันที่เลือกของแต่ละ loan
      loading: true,
      error: null,
      customerId: null
    };
  },
  mounted() {
    // ต้องเป็นลูกค้าที่ login แล้วเท่านั้น
    const ok =
      localStorage.getItem("role") === "customer" &&
      localStorage.getItem("customerLogin") === "true";
    if (!ok) {
      alert("กรุณาเข้าสู่ระบบสมาชิกก่อน");
      return this.$router.push("/clogin");
    }
    try {
      const u = JSON.parse(localStorage.getItem("user") || "null");
      this.customerId = u?.customer_id ?? u?.id ?? null;
    } catch (e) {}
    this.load();
  },
  methods: {
    async load() {
      this.loading = true;
      try {
        const res = await fetch(`${API_LOAN}?action=my&customer_id=${encodeURIComponent(this.customerId)}`);
        const data = await res.json();
        this.loans = data.success ? data.data : [];
        this.loans.forEach((l) => {
          if (!this.extDays[l.loan_id]) this.extDays[l.loan_id] = 3;
        });
        if (!data.success) this.error = data.message;
      } catch (err) {
        this.error = "โหลดข้อมูลไม่สำเร็จ: " + err.message;
      } finally {
        this.loading = false;
      }
    },
    async sendRequest(l) {
      const days = this.extDays[l.loan_id];
      if (!confirm(`ขอขยายเวลา "${l.title}" เพิ่ม ${days} วัน ใช่หรือไม่?`)) return;
      try {
        const res = await fetch(API_LOAN, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            action: "request",
            loan_id: l.loan_id,
            customer_id: this.customerId,
            days
          })
        });
        const data = await res.json();
        alert(data.message);
        if (data.success) this.load();
      } catch (err) {
        alert("เชื่อมต่อเซิร์ฟเวอร์ไม่ได้: " + err.message);
      }
    },
    fmt(d) {
      return d
        ? new Date(d).toLocaleDateString("th-TH", { day: "numeric", month: "short", year: "numeric" })
        : "-";
    },
    isOverdue(l) {
      if (l.status !== "borrowed") return false;
      const today = new Date();
      today.setHours(0, 0, 0, 0);
      return new Date(l.due_date) < today;
    }
  }
};
</script>

<style scoped>
.loan-card { border: none; border-radius: 14px; }
.thumb { width: 70px; height: 95px; object-fit: cover; border-radius: 8px; }
.ext-box { min-width: 200px; }
</style>