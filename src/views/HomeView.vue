<template>
  <div class="home">

    <!-- ===== Hero ===== -->
    <section class="hero text-center">
      <div class="container hero-inner">
        <h1 class="hero-title">BOOK LIBRARY</h1>
        <p class="hero-lead">ค้นหา เลือก และยืมหนังสือที่คุณชอบได้ง่าย ๆ ในที่เดียว</p>

        <div class="col-lg-6 mx-auto">
          <div class="search-pill">
            <input
              v-model="search"
              type="text"
              class="search-input"
              placeholder="ค้นหาชื่อเรื่อง หรือ ผู้แต่ง..."
            />
            <button class="btn-gold" @click="scrollTo('books')">ค้นหา</button>
          </div>
        </div>

        <div class="hero-actions">
          <button class="btn-hero-solid" @click="scrollTo('books')">ดูหนังสือทั้งหมด</button>
          <button class="btn-hero-ghost" @click="scrollTo('how-to')">วิธีการยืม</button>
        </div>

        <!-- สถิติ -->
        <div class="stats">
          <div class="stat">
            <div class="stat-num">{{ books.length }}</div>
            <div class="stat-label">หนังสือทั้งหมด</div>
          </div>
          <div class="stat">
            <div class="stat-num">{{ countAvailable }}</div>
            <div class="stat-label">ว่างให้ยืม</div>
          </div>
          <div class="stat">
            <div class="stat-num">{{ countBorrowed }}</div>
            <div class="stat-label">ถูกยืมอยู่</div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== รายการหนังสือ ===== -->
    <section id="books" class="container books-section">
      <h2 class="section-title">รายการหนังสือ</h2>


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
            <button class="btn btn-clear w-100" @click="clearFilter">ล้างตัวกรอง</button>
          </div>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border" style="color: var(--main)"></div>
        <p class="mt-2">กำลังโหลดข้อมูล...</p>
      </div>
      <div v-if="error" class="alert alert-danger">{{ error }}</div>

      <p v-if="!loading && !error" class="result-count">พบหนังสือ {{ filteredBooks.length }} เล่ม</p>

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
              <h6 class="book-title">{{ book.title }}</h6>
              <p class="book-author">โดย {{ book.author }}</p>
              <div class="mb-3">
                <span class="tag tag-type">{{ book.type_name }}</span>
                <span class="tag tag-pub">{{ book.publisher_name }}</span>
              </div>

              <!-- ถ้าถูกยืม แสดงวันที่คาดว่าจะคืน -->
              <p v-if="getStatus(book) === 'borrowed'" class="due-note">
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
    <section id="how-to" class="how-section">
      <div class="container">
        <h2 class="section-title text-center">วิธีการยืมหนังสือ</h2>
        <p class="section-sub text-center mb-5">ยืมง่าย ๆ เพียง 4 ขั้นตอน</p>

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
              <h5 class="info-title">⏱️ ระยะเวลาการยืม</h5>
              <div class="d-flex gap-3 flex-wrap">
                <div v-for="o in loanOptions" :key="o.days" class="period-chip">
                  <div class="period-num">{{ o.days }}</div>
                  <div class="small">วัน</div>
                </div>
              </div>
              <p class="small text-muted mt-3 mb-0">เลือกระยะเวลาได้ตอนกดยืม</p>
            </div>
          </div>

          <!-- กติกา -->
          <div class="col-lg-6">
            <div class="info-card h-100">
              <h5 class="info-title">📋 กติกาการยืม</h5>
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
                <h4 class="modal-book-title">{{ selectedBook.title }}</h4>
                <p class="text-muted">โดย {{ selectedBook.author }}</p>
                <p class="mb-1"><b>ประเภท:</b> {{ selectedBook.type_name }}</p>
                <p class="mb-1"><b>สำนักพิมพ์:</b> {{ selectedBook.publisher_name }}</p>
                <p class="mb-3">
                  <b>สถานะ:</b>
                  <span class="badge ms-1" :class="'bg-st-' + getStatus(selectedBook)">
                    {{ statusText(selectedBook) }}
                  </span>
                </p>

                <p v-if="getStatus(selectedBook) === 'borrowed'" class="due-note">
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

<!-- ฟอนต์ (ไม่ scoped) -->
<style>
@import url("https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Prompt:wght@300;400;500;600&display=swap");
</style>

<style scoped>
/* ===== โทเคนสี (ธีมเดิม: อินดิโก้ + ม่วง เพิ่มทองแชมเปญเป็นจุดเด่น) ===== */
.home {
  --ink: #1e1b4b;
  --main: #4f46e5;
  --main-dark: #3730a3;
  --violet: #7c3aed;
  --gold: #c9a24b;
  --gold-soft: #e7d4a0;
  --soft: #f5f6fb;
  --line: rgba(30, 27, 75, 0.1);

  font-family: "Prompt", "Segoe UI", Tahoma, sans-serif;
  color: #2b2a4c;
  background: #fff;
}

/* ===== Hero ===== */
.hero {
  position: relative;
  color: #fff;
  background:
    radial-gradient(900px 420px at 88% -10%, rgba(124, 58, 237, 0.55), transparent 60%),
    radial-gradient(700px 380px at 0% 115%, rgba(201, 162, 75, 0.2), transparent 60%),
    linear-gradient(160deg, #1e1b4b 0%, #2e2a85 55%, #3730a3 100%);
}
.hero-inner {
  padding-top: 5.5rem;
  padding-bottom: 4.5rem;
}
.hero-title {
  font-family: "Playfair Display", "Prompt", serif;
  font-weight: 600;
  font-size: clamp(2.4rem, 6vw, 4rem);
  letter-spacing: 0.14em;
  margin-bottom: 1rem;
  color: #fff;
}
.hero-lead {
  font-weight: 300;
  font-size: 1.15rem;
  color: rgba(255, 255, 255, 0.82);
  margin-bottom: 2.25rem;
}

/* ช่องค้นหา */
.search-pill {
  display: flex;
  align-items: center;
  background: #fff;
  border-radius: 999px;
  padding: 6px 6px 6px 24px;
  box-shadow: 0 18px 40px -16px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(231, 212, 160, 0.35);
}
.search-input {
  flex: 1;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  font: inherit;
  font-size: 1.05rem;
  color: var(--ink);
}
.search-input::placeholder {
  color: #9a98b8;
}
.btn-gold {
  border: 0;
  border-radius: 999px;
  padding: 0.7rem 2rem;
  font-weight: 600;
  color: var(--ink);
  background: linear-gradient(135deg, #e7d4a0, #c9a24b);
  transition: filter 0.2s, transform 0.2s;
}
.btn-gold:hover {
  filter: brightness(1.06);
  transform: translateY(-1px);
}

/* ปุ่มใน hero */
.hero-actions {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-top: 1.75rem;
}
.btn-hero-solid,
.btn-hero-ghost {
  border-radius: 999px;
  padding: 0.7rem 2rem;
  font-weight: 500;
  transition: background 0.2s, color 0.2s, border-color 0.2s;
}
.btn-hero-solid {
  background: #fff;
  color: var(--main-dark);
  border: 1px solid #fff;
}
.btn-hero-solid:hover {
  background: var(--gold-soft);
  border-color: var(--gold-soft);
}
.btn-hero-ghost {
  background: transparent;
  color: #fff;
  border: 1px solid rgba(255, 255, 255, 0.45);
}
.btn-hero-ghost:hover {
  border-color: var(--gold-soft);
  color: var(--gold-soft);
}

/* สถิติ */
.stats {
  display: flex;
  justify-content: center;
  margin-top: 3.25rem;
}
.stat {
  padding: 0 clamp(1.25rem, 5vw, 3rem);
  border-left: 1px solid rgba(231, 212, 160, 0.35);
}
.stat:first-child {
  border-left: 0;
}
.stat-num {
  font-family: "Playfair Display", serif;
  font-size: 2.4rem;
  font-weight: 600;
  line-height: 1.1;
  color: var(--gold-soft);
}
.stat-label {
  font-size: 0.85rem;
  font-weight: 300;
  color: rgba(255, 255, 255, 0.75);
  margin-top: 4px;
}

/* ===== หัวข้อ ===== */
.books-section {
  padding-top: 4.5rem;
  padding-bottom: 4.5rem;
}
.section-title {
  position: relative;
  display: block;
  font-weight: 600;
  font-size: 1.9rem;
  color: var(--ink);
  margin-bottom: 0.5rem;
  padding-bottom: 0.9rem;
}
.section-title::after {
  content: "";
  position: absolute;
  left: 0;
  bottom: 0;
  width: 48px;
  height: 3px;
  border-radius: 3px;
  background: linear-gradient(90deg, var(--gold), var(--gold-soft));
}
.section-title.text-center::after {
  left: 50%;
  transform: translateX(-50%);
}
.section-sub {
  color: #6b6a8c;
  font-weight: 300;
  margin-bottom: 1.75rem;
}
.section-sub.mb-5 {
  margin-bottom: 3rem;
}
.result-count {
  color: #6b6a8c;
  font-size: 0.9rem;
}

/* ===== ตัวกรอง ===== */
.filter-box {
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 22px;
  box-shadow: 0 14px 34px -24px rgba(30, 27, 75, 0.35);
}
.filter-box .form-label {
  color: var(--ink);
  font-size: 0.9rem;
}
.filter-box .form-select {
  border-radius: 10px;
  border-color: var(--line);
  padding: 0.6rem 0.9rem;
}
.filter-box .form-select:focus {
  border-color: var(--main);
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
}
.btn-clear {
  border-radius: 10px;
  padding: 0.6rem;
  border: 1px solid var(--line);
  color: var(--main-dark);
  background: var(--soft);
}
.btn-clear:hover {
  border-color: var(--gold);
  color: var(--ink);
  background: #fff;
}

/* ===== ปุ่ม (ใช้ตัวแปรของ Bootstrap 5.3 ให้เป็นธีมเดียวกัน) ===== */
.home .btn-primary {
  --bs-btn-bg: var(--main);
  --bs-btn-border-color: var(--main);
  --bs-btn-hover-bg: var(--ink);
  --bs-btn-hover-border-color: var(--ink);
  --bs-btn-active-bg: var(--ink);
  --bs-btn-active-border-color: var(--ink);
  --bs-btn-disabled-bg: var(--main);
  --bs-btn-disabled-border-color: var(--main);
  border-radius: 10px;
  font-weight: 500;
  padding: 0.6rem 1rem;
}
.home .btn-outline-primary {
  --bs-btn-color: var(--main-dark);
  --bs-btn-border-color: rgba(79, 70, 229, 0.35);
  --bs-btn-hover-bg: var(--main);
  --bs-btn-hover-border-color: var(--main);
  --bs-btn-active-bg: var(--main);
  --bs-btn-active-border-color: var(--main);
  border-radius: 10px;
}
.home .btn-warning {
  --bs-btn-color: var(--ink);
  --bs-btn-hover-color: var(--ink);
  --bs-btn-active-color: var(--ink);
  border: 0;
  border-radius: 10px;
  font-weight: 600;
  padding: 0.7rem 1rem;
  background: linear-gradient(135deg, #e7d4a0, #c9a24b);
}
.home .btn-warning:hover {
  filter: brightness(1.06);
}
.home .btn-success {
  border-radius: 10px;
  font-weight: 500;
  padding: 0.7rem 1rem;
}
.home .btn-secondary {
  border-radius: 10px;
  padding: 0.7rem 1rem;
}

/* ===== การ์ดหนังสือ ===== */
.book-card {
  border: 1px solid var(--line);
  border-radius: 16px;
  overflow: hidden;
  background: #fff;
  box-shadow: 0 1px 2px rgba(30, 27, 75, 0.06), 0 18px 32px -22px rgba(30, 27, 75, 0.4);
  transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
}
.book-card:hover {
  transform: translateY(-6px);
  border-color: rgba(201, 162, 75, 0.55);
  box-shadow: 0 1px 2px rgba(30, 27, 75, 0.06), 0 28px 40px -20px rgba(55, 48, 163, 0.45);
}
.book-card .card-body {
  padding: 1.1rem 1.1rem 1.2rem;
}
.cover {
  position: relative;
  height: 260px;
  background: linear-gradient(160deg, #ecebf8, #d9d6f0);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.cover-modal {
  height: 300px;
  border-radius: 14px;
  box-shadow: 0 20px 30px -20px rgba(30, 27, 75, 0.55);
}
.cover img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.cover-empty {
  color: #9a98b8;
  font-size: 0.85rem;
}

/* ป้ายสถานะบนรูปปก */
.status-badge {
  position: absolute;
  top: 12px;
  left: 12px;
  padding: 4px 13px;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 500;
  color: #fff;
  z-index: 2;
  backdrop-filter: blur(6px);
  box-shadow: 0 6px 14px -6px rgba(0, 0, 0, 0.5);
}
.st-available { background: rgba(21, 128, 61, 0.92); }
.st-borrowed  { background: rgba(185, 28, 28, 0.92); }
.st-closed    { background: rgba(75, 85, 99, 0.92); }

/* สีป้ายใน modal */
.bg-st-available { background: #15803d; }
.bg-st-borrowed  { background: #b91c1c; }
.bg-st-closed    { background: #6b7280; }

.book-title {
  font-weight: 600;
  color: var(--ink);
  line-height: 1.4;
  margin-bottom: 0.25rem;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 2.8em;
}
.book-author {
  color: #6b6a8c;
  font-size: 0.85rem;
  font-weight: 300;
  margin-bottom: 0.75rem;
}
.tag {
  display: inline-block;
  font-size: 0.75rem;
  font-weight: 500;
  padding: 3px 10px;
  border-radius: 999px;
  margin-right: 4px;
  margin-bottom: 4px;
}
.tag-type {
  background: #eef2ff;
  color: var(--main-dark);
}
.tag-pub {
  background: #faf5e4;
  color: #8a6a1f;
}
.due-note {
  font-size: 0.82rem;
  color: #b91c1c;
  margin-bottom: 0.75rem;
}

/* ===== ส่วนวิธีการยืม ===== */
.how-section {
  padding: 5rem 0;
  background:
    radial-gradient(600px 300px at 100% 0%, rgba(124, 58, 237, 0.08), transparent 60%),
    var(--soft);
}
.step-card {
  position: relative;
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 2rem 1.25rem 1.5rem;
  box-shadow: 0 18px 34px -26px rgba(30, 27, 75, 0.45);
}
.step-num {
  position: absolute;
  top: -16px;
  left: 50%;
  transform: translateX(-50%);
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: var(--ink);
  color: var(--gold-soft);
  font-family: "Playfair Display", serif;
  font-weight: 600;
  line-height: 32px;
  border: 1px solid var(--gold);
}
.step-icon {
  font-size: 2.2rem;
  margin-bottom: 0.6rem;
}
.step-card h6 {
  color: var(--ink);
}
.info-card {
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 1.75rem;
  box-shadow: 0 18px 34px -26px rgba(30, 27, 75, 0.45);
}
.info-title {
  font-weight: 600;
  color: var(--ink);
  margin-bottom: 1.1rem;
}
.period-chip {
  width: 92px;
  text-align: center;
  padding: 14px 0;
  border-radius: 16px;
  background: linear-gradient(160deg, #1e1b4b, #3730a3);
  color: #fff;
}
.period-num {
  font-family: "Playfair Display", serif;
  font-size: 1.9rem;
  font-weight: 600;
  line-height: 1.1;
  color: var(--gold-soft);
}
.rule-list {
  padding-left: 1.2rem;
}
.rule-list li {
  margin-bottom: 0.6rem;
  line-height: 1.7;
}
.rule-list li::marker {
  color: var(--gold);
}

/* ===== Modal ===== */
.modal-content {
  border: 0;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 40px 80px -30px rgba(30, 27, 75, 0.6);
}
.modal-header {
  color: #fff;
  border-bottom: 0;
  background: linear-gradient(135deg, #1e1b4b, #3730a3);
}
.modal-header .modal-title {
  font-weight: 500;
}
.modal-header .btn-close {
  filter: invert(1) grayscale(1) brightness(2);
}
.modal-body {
  padding: 1.5rem;
}
.modal-book-title {
  font-weight: 600;
  color: var(--ink);
}
.return-preview {
  background: #faf5e4;
  border-left: 4px solid var(--gold);
  border-radius: 8px;
  padding: 10px 14px;
  color: #5c4710;
}

/* ===== มือถือ ===== */
@media (max-width: 575.98px) {
  .hero-inner {
    padding-top: 4rem;
    padding-bottom: 3rem;
  }
  .stat {
    padding: 0 1rem;
  }
  .stat-num {
    font-size: 1.9rem;
  }
  .cover {
    height: 220px;
  }
}

/* ===== เคารพการตั้งค่าลดการเคลื่อนไหว ===== */
@media (prefers-reduced-motion: reduce) {
  .book-card,
  .btn-gold,
  .btn-hero-solid,
  .btn-hero-ghost {
    transition: none;
  }
  .book-card:hover {
    transform: none;
  }
}
</style>