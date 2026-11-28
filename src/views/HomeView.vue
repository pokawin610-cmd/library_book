<template>
  <div class="home">

    <!-- ===== Hero ===== -->
    <section class="hero text-center">
      <div class="container py-5">
        <div class="hero-icon mb-3">📚</div>
        <h1 class="display-5 fw-bold">BOOK LIBRARY</h1>
        <p class="lead mb-4">ค้นหา เลือก และยืมหนังสือที่คุณชอบได้ง่าย ๆ ในที่เดียว</p>

        <div class="col-lg-6 mx-auto">
          <div class="input-group input-group-lg shadow-sm">
            <input
              v-model="search"
              type="text"
              class="form-control"
              placeholder="ค้นหาชื่อเรื่อง หรือ ผู้แต่ง..."
            />
            <button class="btn btn-warning px-4" @click="scrollTo('books')">ค้นหา</button>
          </div>
        </div>

        <div class="mt-4 d-flex gap-2 justify-content-center flex-wrap">
          <button class="btn btn-light btn-lg px-4" @click="scrollTo('books')">ดูหนังสือทั้งหมด</button>
          <button class="btn btn-outline-light btn-lg px-4" @click="scrollTo('how-to')">วิธีการยืม</button>
        </div>

        <!-- สถิติ -->
        <div class="row g-3 justify-content-center mt-4">
          <div class="col-4 col-md-2">
            <div class="stat">
              <div class="stat-num">{{ books.length }}</div>
              <div class="stat-label">หนังสือทั้งหมด</div>
            </div>
          </div>
          <div class="col-4 col-md-2">
            <div class="stat">
              <div class="stat-num">{{ countAvailable }}</div>
              <div class="stat-label">ว่างให้ยืม</div>
            </div>
          </div>
          <div class="col-4 col-md-2">
            <div class="stat">
              <div class="stat-num">{{ countBorrowed }}</div>
              <div class="stat-label">ถูกยืมอยู่</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== รายการหนังสือ ===== -->
    <section id="books" class="container py-5">
      <h2 class="section-title">รายการหนังสือ</h2>
      <p class="text-muted mb-4">เลือกประเภทหรือสำนักพิมพ์เพื่อกรองรายการที่ต้องการ</p>

      <!-- ตัวกรอง -->
      <div class="filter-box mb-4">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label fw-semibold">ประเภทหนังสือ</label>
            <select v-model="selectedType" class="form-select">
              <option value="">ทั้งหมด</option>
              <option v-for="t in types" :key="t.type_id" :value="t.type_id">
                {{ t.type_name }}
              </option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">สำนักพิมพ์</label>
            <select v-model="selectedPublisher" class="form-select">
              <option value="">ทั้งหมด</option>
              <option v-for="p in publishers" :key="p.publisher_id" :value="p.publisher_id">
                {{ p.publisher_name }}
              </option>
            </select>
          </div>
          <div class="col-md-4">
            <button class="btn btn-outline-secondary w-100" @click="clearFilter">ล้างตัวกรอง</button>
          </div>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary"></div>
        <p class="mt-2">กำลังโหลดข้อมูล...</p>
      </div>
      <div v-if="error" class="alert alert-danger">{{ error }}</div>

      <p v-if="!loading && !error" class="text-muted">พบหนังสือ {{ filteredBooks.length }} เล่ม</p>

      <!-- การ์ดหนังสือ -->
      <div class="row g-4">
        <div v-for="book in filteredBooks" :key="book.book_id" class="col-6 col-md-4 col-lg-3">
          <div class="card book-card h-100">
            <div class="cover">
              <span class="cover-empty">ไม่มีรูปภาพ</span>
              <img
                v-if="book.image"
                :src="imgUrl + book.image"
                :alt="book.title"
                @error="$event.target.style.display = 'none'"
              />
              <span class="status-badge" :class="'st-' + getStatus(book)">
                {{ statusText(book) }}
              </span>
            </div>

            <div class="card-body d-flex flex-column">
              <h6 class="card-title fw-bold mb-1">{{ book.title }}</h6>
              <p class="text-muted small mb-2">โดย {{ book.author }}</p>
              <div class="mb-2">
                <span class="badge bg-info-subtle text-info-emphasis me-1">{{ book.type_name }}</span>
                <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ book.publisher_name }}</span>
              </div>

              <!-- ถ้าถูกยืม แสดงวันที่คาดว่าจะคืน -->
              <p v-if="getStatus(book) === 'borrowed'" class="small text-danger mb-2">
                คาดว่าจะคืน: {{ dueOf(book) ? formatDate(dueOf(book)) : "ไม่ระบุ" }}
              </p>

              <button class="btn btn-primary mt-auto w-100" @click="openDetail(book)">
                ดูรายละเอียด / ยืม
              </button>
            </div>
          </div>
        </div>
      </div>

      <div v-if="!loading && !error && filteredBooks.length === 0" class="text-center py-5 text-muted">
        <div class="fs-1">🔍</div>
        <p>ไม่พบหนังสือที่ตรงกับเงื่อนไข</p>
      </div>
    </section>

    <!-- ===== รายละเอียดการยืม ===== -->
    <section id="how-to" class="how-section py-5">
      <div class="container">
        <h2 class="section-title text-center">วิธีการยืมหนังสือ</h2>
        <p class="text-muted text-center mb-5">ยืมง่าย ๆ เพียง 4 ขั้นตอน</p>

        <div class="row g-4">
          <div v-for="(s, i) in steps" :key="i" class="col-md-6 col-lg-3">
            <div class="step-card text-center h-100">
              <div class="step-num">{{ i + 1 }}</div>
              <div class="step-icon">{{ s.icon }}</div>
              <h6 class="fw-bold">{{ s.title }}</h6>
              <p class="small text-muted mb-0">{{ s.desc }}</p>
            </div>
          </div>
        </div>

        <div class="row g-4 mt-4">
          <!-- ระยะเวลายืม -->
          <div class="col-lg-6">
            <div class="info-card h-100">
              <h5 class="fw-bold mb-3">⏱️ ระยะเวลาการยืม</h5>
              <div class="d-flex gap-2 flex-wrap">
                <div v-for="o in loanOptions" :key="o.days" class="period-chip">
                  <div class="fs-4 fw-bold">{{ o.days }}</div>
                  <div class="small">วัน</div>
                </div>
              </div>
              <p class="small text-muted mt-3 mb-0">เลือกระยะเวลาได้ตอนกดยืม</p>
            </div>
          </div>

          <!-- กติกา -->
          <div class="col-lg-6">
            <div class="info-card h-100">
              <h5 class="fw-bold mb-3">📋 กติกาการยืม</h5>
              <ul class="rule-list mb-0">
                <li>ต้อง <b>สมัครสมาชิกและเข้าสู่ระบบ</b> ก่อนจึงจะยืมได้</li>
                <li>หนังสือที่ขึ้นสถานะ <b>"ถูกยืมแล้ว"</b> จะยืมไม่ได้จนกว่าจะมีการคืน</li>
                <li>ต้องการต่อเวลา ให้ <b>ส่งคำขอขยายเวลา</b> (เมนู My Loans) และรอพนักงานอนุมัติ</li>
                <li>คืนหนังสือที่เคาน์เตอร์ พนักงานจะเป็นผู้บันทึกการคืน</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== Modal รายละเอียดหนังสือ ===== -->
    <div class="modal fade" id="bookModal" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" v-if="selectedBook">
          <div class="modal-header">
            <h5 class="modal-title">รายละเอียดหนังสือ</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-4">
              <div class="col-md-4">
                <div class="cover cover-modal">
                  <span class="cover-empty">ไม่มีรูปภาพ</span>
                  <img
                    v-if="selectedBook.image"
                    :src="imgUrl + selectedBook.image"
                    :alt="selectedBook.title"
                    @error="$event.target.style.display = 'none'"
                  />
                </div>
              </div>

              <div class="col-md-8">
                <h4 class="fw-bold">{{ selectedBook.title }}</h4>
                <p class="text-muted">โดย {{ selectedBook.author }}</p>
                <p class="mb-1"><b>ประเภท:</b> {{ selectedBook.type_name }}</p>
                <p class="mb-1"><b>สำนักพิมพ์:</b> {{ selectedBook.publisher_name }}</p>
                <p class="mb-3">
                  <b>สถานะ:</b>
                  <span class="badge ms-1" :class="'bg-st-' + getStatus(selectedBook)">
                    {{ statusText(selectedBook) }}
                  </span>
                </p>

                <p v-if="getStatus(selectedBook) === 'borrowed'" class="text-danger small">
                  คาดว่าจะคืนวันที่:
                  {{ dueOf(selectedBook) ? formatDate(dueOf(selectedBook)) : "ไม่ระบุ" }}
                </p>

                <hr />

                <!-- เลือกระยะเวลา -->
                <label class="form-label fw-semibold">เลือกระยะเวลาการยืม</label>
                <div class="d-flex gap-2 mb-3">
                  <button
                    v-for="o in loanOptions"
                    :key="o.days"
                    type="button"
                    class="btn"
                    :class="selectedDays === o.days ? 'btn-primary' : 'btn-outline-primary'"
                    @click="selectedDays = o.days"
                  >
                    {{ o.days }} วัน
                  </button>
                </div>

                <div class="return-preview mb-3">
                  ถ้ายืมวันนี้ ครบกำหนดคืนวันที่ <b>{{ previewDueDate }}</b>
                </div>

                <!-- ===== ปุ่มยืม (เปลี่ยนตามสถานะผู้ใช้) ===== -->
                <!-- 1) ยังไม่ login -->
                <button v-if="!isCustomerLogin && !isAdminLogin"
                        class="btn btn-warning w-100" @click="goLogin">
                  🔑 เข้าสู่ระบบเพื่อยืมหนังสือ
                </button>

                <!-- 2) เป็นพนักงาน -->
                <button v-else-if="isAdminLogin" class="btn btn-secondary w-100" disabled>
                  พนักงานไม่สามารถยืมหนังสือได้ (ใช้บัญชีสมาชิก)
                </button>

                <!-- 3) เป็นลูกค้า แต่หนังสือยืมไม่ได้ -->
                <button v-else-if="getStatus(selectedBook) !== 'available'"
                        class="btn btn-secondary w-100" disabled>
                  ยืมไม่ได้ในตอนนี้ ({{ statusText(selectedBook) }})
                </button>

                <!-- 4) ลูกค้า + หนังสือว่าง → ยืมได้ -->
                <button v-else class="btn btn-success w-100" :disabled="borrowing" @click="borrow">
                  <span v-if="borrowing" class="spinner-border spinner-border-sm me-1"></span>
                  📖 ยืมเล่มนี้ ({{ selectedDays }} วัน)
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script>
import { ref, computed, onMounted } from "vue";
import { useRouter } from "vue-router";

export default {
  name: "HomeView",
  setup() {
    const router = useRouter();
    const API = "http://localhost/library_book/php_api/api_book.php";
    const API_LOAN = "http://localhost/library_book/php_api/api_loan.php";
    const imgUrl = "http://localhost/library_book/php_api/uploads/";

    const books = ref([]);
    const types = ref([]);
    const publishers = ref([]);
    const loading = ref(true);
    const error = ref(null);

    // วันที่คาดว่าจะคืน ของหนังสือที่ถูกยืมอยู่  { book_id: "2026-12-05" }
    const dueMap = ref({});
    const dueOf = (book) => dueMap.value[book.book_id] || book.due_date;

    // ตัวกรอง
    const search = ref("");
    const selectedType = ref("");
    const selectedPublisher = ref("");

    // modal รายละเอียด
    const selectedBook = ref(null);
    const selectedDays = ref(7);
    const borrowing = ref(false);
    let modalInstance = null;

    const loanOptions = [{ days: 3 }, { days: 7 }, { days: 14 }];

    const steps = [
      { icon: "📝", title: "สมัครสมาชิก", desc: "กรอกข้อมูลเพื่อสร้างบัญชีสมาชิกของคุณ" },
      { icon: "🔑", title: "เข้าสู่ระบบ", desc: "ล็อกอินก่อนเพื่อใช้งานการยืมหนังสือ" },
      { icon: "📖", title: "เลือกหนังสือ", desc: "เลือกเล่มที่ว่าง และเลือกระยะเวลา 3 / 7 / 14 วัน" },
      { icon: "✅", title: "คืนหนังสือ", desc: "นำมาคืนเมื่อครบกำหนด หรือขอขยายเวลาได้" }
    ];

    // ====== เช็คสถานะ login (อ่านจาก localStorage ตัวเดียวกับ Navbar) ======
    // ใช้ ref เพื่อให้ปุ่มใน modal เปลี่ยนตามทันที
    const isCustomerLogin = ref(false);
    const isAdminLogin = ref(false);
    const refreshLogin = () => {
      isCustomerLogin.value =
        localStorage.getItem("role") === "customer" &&
        localStorage.getItem("customerLogin") === "true";
      isAdminLogin.value = !isCustomerLogin.value && localStorage.getItem("adminLogin") === "true";
    };

    // ดึง customer_id ของคนที่ login อยู่ (เก็บไว้ใน localStorage "user")
    const getCustomerId = () => {
      try {
        const u = JSON.parse(localStorage.getItem("user") || "null");
        return u?.customer_id ?? u?.id ?? null;
      } catch (e) {
        return null;
      }
    };

    // โหลดข้อมูล
    const fetchBooks = async () => {
      try {
        const res = await fetch(API);
        const data = await res.json();
        books.value = data.success ? data.data : [];
      } catch (err) {
        error.value = "โหลดข้อมูลไม่สำเร็จ: " + err.message;
      } finally {
        loading.value = false;
      }
    };

    const fetchDue = async () => {
      try {
        const res = await fetch(API_LOAN + "?action=active");
        const data = await res.json();
        const map = {};
        if (data.success) data.data.forEach((r) => (map[r.book_id] = r.due_date));
        dueMap.value = map;
      } catch (err) {
        // ไม่ critical: ถ้าโหลดไม่ได้ก็แค่ไม่โชว์วันที่
      }
    };

    const fetchOptions = async () => {
      try {
        const resType = await fetch(API + "?list=type");
        const dataType = await resType.json();
        types.value = dataType.success ? dataType.data : [];

        const resPub = await fetch(API + "?list=publisher");
        const dataPub = await resPub.json();
        publishers.value = dataPub.success ? dataPub.data : [];
      } catch (err) {
        error.value = "โหลดข้อมูลไม่สำเร็จ: " + err.message;
      }
    };

    // สถานะ: closed (ปิดให้ยืม) / borrowed (ถูกยืม) / available (ว่าง)
    const getStatus = (book) => {
      if (Number(book.is_active) === 0) return "closed";
      if (book.status === "borrowed") return "borrowed";
      return "available";
    };

    const statusText = (book) => {
      const s = getStatus(book);
      if (s === "closed") return "ปิดให้ยืม";
      if (s === "borrowed") return "ถูกยืมแล้ว";
      return "ว่าง";
    };

    // กรองหนังสือ
    const filteredBooks = computed(() => {
      return books.value.filter((b) => {
        const q = search.value.trim().toLowerCase();
        const matchSearch =
          !q ||
          (b.title || "").toLowerCase().includes(q) ||
          (b.author || "").toLowerCase().includes(q);
        const matchType = !selectedType.value || String(b.type_id) === String(selectedType.value);
        const matchPub =
          !selectedPublisher.value || String(b.publisher_id) === String(selectedPublisher.value);
        return matchSearch && matchType && matchPub;
      });
    });

    const countAvailable = computed(
      () => books.value.filter((b) => getStatus(b) === "available").length
    );
    const countBorrowed = computed(
      () => books.value.filter((b) => getStatus(b) === "borrowed").length
    );

    const clearFilter = () => {
      search.value = "";
      selectedType.value = "";
      selectedPublisher.value = "";
    };

    // วันที่
    const formatDate = (d) => {
      return new Date(d).toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric"
      });
    };

    const previewDueDate = computed(() => {
      const d = new Date();
      d.setDate(d.getDate() + selectedDays.value);
      return d.toLocaleDateString("th-TH", { day: "numeric", month: "long", year: "numeric" });
    });

    // เปิด modal รายละเอียด
    const openDetail = (book) => {
      refreshLogin(); // เช็ค login ใหม่ทุกครั้งที่เปิด
      selectedBook.value = book;
      selectedDays.value = 7;
      // รอให้ modal render ก่อนค่อยเปิด
      setTimeout(() => {
        const modalEl = document.getElementById("bookModal");
        modalInstance = new window.bootstrap.Modal(modalEl);
        modalInstance.show();
      }, 0);
    };

    // ไปหน้า login ลูกค้า (ปิด modal ก่อน)
    const goLogin = () => {
      if (modalInstance) modalInstance.hide();
      router.push("/clogin");
    };

    // ===== กดยืมหนังสือ =====
    const borrow = async () => {
      const cid = getCustomerId();
      if (!cid) {
        alert("ไม่พบข้อมูลสมาชิก กรุณาเข้าสู่ระบบใหม่");
        return goLogin();
      }
      if (!confirm(`ยืม "${selectedBook.value.title}" เป็นเวลา ${selectedDays.value} วัน ใช่หรือไม่?`)) return;

      borrowing.value = true;
      try {
        const res = await fetch(API_LOAN, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            action: "borrow",
            customer_id: cid,
            book_id: selectedBook.value.book_id,
            days: selectedDays.value
          })
        });
        const data = await res.json();
        alert(data.message);
        if (data.success) {
          if (modalInstance) modalInstance.hide();
          await fetchBooks(); // โหลดใหม่ ให้สถานะเปลี่ยนเป็น "ถูกยืมแล้ว"
          await fetchDue();
        }
      } catch (err) {
        alert("เชื่อมต่อเซิร์ฟเวอร์ไม่ได้: " + err.message);
      } finally {
        borrowing.value = false;
      }
    };

    const scrollTo = (id) => {
      const el = document.getElementById(id);
      if (el) el.scrollIntoView({ behavior: "smooth" });
    };

    onMounted(() => {
      refreshLogin();
      fetchBooks();
      fetchDue();
      fetchOptions();
    });

    return {
      imgUrl,
      books,
      types,
      publishers,
      loading,
      error,
      search,
      selectedType,
      selectedPublisher,
      selectedBook,
      selectedDays,
      borrowing,
      loanOptions,
      steps,
      filteredBooks,
      countAvailable,
      countBorrowed,
      previewDueDate,
      isCustomerLogin,
      isAdminLogin,
      dueOf,
      getStatus,
      statusText,
      clearFilter,
      formatDate,
      openDetail,
      goLogin,
      borrow,
      scrollTo
    };
  }
};
</script>

<style scoped>
/* ===== สี ===== */
.home {
  --main: #4f46e5;
  --main-dark: #3730a3;
  --soft: #f5f6fb;
}

/* ===== Hero ===== */
.hero {
  background: linear-gradient(135deg, var(--main-dark), var(--main) 60%, #7c3aed);
  color: #fff;
}
.hero-icon {
  font-size: 3.5rem;
}
.stat {
  background: rgba(255, 255, 255, 0.15);
  border-radius: 14px;
  padding: 12px 6px;
}
.stat-num {
  font-size: 1.8rem;
  font-weight: 700;
}
.stat-label {
  font-size: 0.8rem;
  opacity: 0.9;
}

/* ===== หัวข้อ ===== */
.section-title {
  font-weight: 700;
  position: relative;
  display: inline-block;
  margin-bottom: 4px;
}
.section-title::after {
  content: "";
  display: block;
  width: 50%;
  height: 4px;
  border-radius: 4px;
  background: var(--main);
  margin-top: 6px;
}
.text-center .section-title::after {
  margin-left: auto;
  margin-right: auto;
}

/* ===== ตัวกรอง ===== */
.filter-box {
  background: var(--soft);
  border-radius: 16px;
  padding: 20px;
}

/* ===== การ์ดหนังสือ ===== */
.book-card {
  border: none;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
  transition: transform 0.2s, box-shadow 0.2s;
}
.book-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 24px rgba(79, 70, 229, 0.2);
}
.cover {
  position: relative;
  height: 240px;
  background: #e9ecf5;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.cover-modal {
  height: 280px;
  border-radius: 12px;
}
.cover img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.cover-empty {
  color: #9aa1b5;
  font-size: 0.85rem;
}

/* ป้ายสถานะบนรูปปก */
.status-badge {
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 0.78rem;
  font-weight: 600;
  color: #fff;
  z-index: 2;
}
.st-available { background: #16a34a; }
.st-borrowed  { background: #dc2626; }
.st-closed    { background: #6b7280; }

/* สีป้ายใน modal */
.bg-st-available { background: #16a34a; }
.bg-st-borrowed  { background: #dc2626; }
.bg-st-closed    { background: #6b7280; }

.return-preview {
  background: #eef2ff;
  border-left: 4px solid var(--main);
  border-radius: 8px;
  padding: 10px 14px;
}

/* ===== ส่วนวิธีการยืม ===== */
.how-section {
  background: var(--soft);
}
.step-card {
  position: relative;
  background: #fff;
  border-radius: 16px;
  padding: 28px 18px 20px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
}
.step-num {
  position: absolute;
  top: -14px;
  left: 50%;
  transform: translateX(-50%);
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: var(--main);
  color: #fff;
  font-weight: 700;
  line-height: 30px;
}
.step-icon {
  font-size: 2.2rem;
  margin-bottom: 8px;
}
.info-card {
  background: #fff;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
}
.period-chip {
  width: 90px;
  text-align: center;
  padding: 12px 0;
  border-radius: 14px;
  background: #eef2ff;
  color: var(--main-dark);
}
.rule-list {
  padding-left: 1.2rem;
}
.rule-list li {
  margin-bottom: 8px;
}
</style>