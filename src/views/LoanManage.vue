<template>
  <div class="container py-4">
    <h2 class="fw-bold mb-1">🗂️ จัดการการยืม-คืน (พนักงาน)</h2>
    <p class="text-muted">บันทึกการคืนหนังสือ และอนุมัติคำขอขยายเวลา</p>

    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <!-- ===== คำขอขยายเวลา ===== -->
    <div class="card shadow-sm mb-4 box">
      <div class="card-header bg-warning-subtle fw-bold">
        ⏳ คำขอขยายเวลาที่รออนุมัติ
        <span class="badge bg-warning text-dark ms-1">{{ requests.length }}</span>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>หนังสือ</th>
              <th>ผู้ยืม</th>
              <th>กำหนดคืนเดิม</th>
              <th>ขอเพิ่ม</th>
              <th>กำหนดคืนใหม่</th>
              <th class="text-end">ดำเนินการ</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="requests.length === 0">
              <td colspan="6" class="text-center text-muted py-3">ไม่มีคำขอที่รออนุมัติ</td>
            </tr>
            <tr v-for="r in requests" :key="r.request_id">
              <td>{{ r.title }}</td>
              <td>{{ r.customer_name }}</td>
              <td>{{ fmt(r.old_due_date) }}</td>
              <td>{{ r.requested_days }} วัน</td>
              <td class="fw-bold text-primary">{{ fmt(r.new_due_date) }}</td>
              <td class="text-end">
                <button class="btn btn-success btn-sm me-1" @click="respond(r, true)">อนุมัติ</button>
                <button class="btn btn-outline-danger btn-sm" @click="respond(r, false)">ไม่อนุมัติ</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ===== รายการยืมทั้งหมด ===== -->
    <div class="card shadow-sm box">
      <div class="card-header d-flex justify-content-between align-items-center fw-bold">
        <span>📚 รายการยืม</span>
        <div class="form-check form-switch mb-0 fw-normal">
          <input class="form-check-input" type="checkbox" id="onlyBorrowed" v-model="onlyBorrowed" />
          <label class="form-check-label" for="onlyBorrowed">แสดงเฉพาะที่ยังไม่คืน</label>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>หนังสือ</th>
              <th>ผู้ยืม</th>
              <th>วันที่ยืม</th>
              <th>กำหนดคืน</th>
              <th>สถานะ</th>
              <th class="text-end">ดำเนินการ</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="shownLoans.length === 0">
              <td colspan="7" class="text-center text-muted py-3">ไม่มีรายการ</td>
            </tr>
            <tr v-for="l in shownLoans" :key="l.loan_id">
              <td>{{ l.loan_id }}</td>
              <td>{{ l.title }}</td>
              <td>{{ l.customer_name }}</td>
              <td>{{ fmt(l.borrow_date) }}</td>
              <td :class="isOverdue(l) ? 'text-danger fw-bold' : ''">{{ fmt(l.due_date) }}</td>
              <td>
                <span v-if="l.status === 'returned'" class="badge bg-secondary">
                  คืนแล้ว {{ fmt(l.return_date) }}
                </span>
                <span v-else-if="isOverdue(l)" class="badge bg-danger">เกินกำหนด</span>
                <span v-else class="badge bg-success">กำลังยืม</span>
              </td>
              <td class="text-end">
                <button v-if="l.status === 'borrowed'" class="btn btn-primary btn-sm" @click="returnBook(l)">
                  บันทึกการคืน
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script>
const API_LOAN = "http://localhost/library_book/php_api/api_loan.php";

export default {
  name: "LoanManage",
  data() {
    return {
      loans: [],
      requests: [],
      onlyBorrowed: true,
      error: null,
      empId: null
    };
  },
  computed: {
    shownLoans() {
      return this.onlyBorrowed ? this.loans.filter((l) => l.status === "borrowed") : this.loans;
    }
  },
  mounted() {
    // ต้องเป็นพนักงานที่ login แล้วเท่านั้น
    if (localStorage.getItem("adminLogin") !== "true") {
      alert("เฉพาะพนักงานเท่านั้น");
      return this.$router.push("/login");
    }
    try {
      const u = JSON.parse(localStorage.getItem("user") || "null");
      this.empId = u?.emp_id ?? u?.id ?? null;
    } catch (e) {}
    this.load();
  },
  methods: {
    async load() {
      try {
        const [a, b] = await Promise.all([
          fetch(API_LOAN + "?action=all").then((r) => r.json()),
          fetch(API_LOAN + "?action=requests").then((r) => r.json())
        ]);
        this.loans = a.success ? a.data : [];
        this.requests = b.success ? b.data : [];
        this.error = a.success && b.success ? null : a.message || b.message;
      } catch (err) {
        this.error = "โหลดข้อมูลไม่สำเร็จ: " + err.message;
      }
    },
    async post(body) {
      const res = await fetch(API_LOAN, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body)
      });
      return res.json();
    },
    async returnBook(l) {
      if (!confirm(`บันทึกการคืน "${l.title}" ของ ${l.customer_name} ใช่หรือไม่?`)) return;
      const data = await this.post({ action: "return", loan_id: l.loan_id });
      alert(data.message);
      this.load();
    },
    async respond(r, approve) {
      const txt = approve ? "อนุมัติ" : "ไม่อนุมัติ";
      if (!confirm(`${txt}คำขอของ ${r.customer_name} ใช่หรือไม่?`)) return;
      const data = await this.post({
        action: "respond",
        request_id: r.request_id,
        approve,
        emp_id: this.empId
      });
      alert(data.message);
      this.load();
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
.box { border: none; border-radius: 14px; overflow: hidden; }
</style>