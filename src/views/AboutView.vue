<template>
  <div class="about">

    <!-- ===== หัวหน้า ===== -->
    <section class="about-hero text-center">
      <div class="container py-5">
        <div class="fs-1 mb-2">📚</div>
        <h1 class="fw-bold">เกี่ยวกับ BOOK LIBRARY</h1>
        <p class="lead mb-0">ระบบยืม-คืนหนังสือออนไลน์ ค้นหา เลือก และยืมได้ง่าย ๆ ในที่เดียว</p>
      </div>
    </section>

    <div class="container py-5">

      <!-- ===== ระบบทำอะไรได้บ้าง ===== -->
      <h2 class="section-title">ระบบของเรา</h2>
      <div class="row g-4 mt-1 mb-5">
        <div v-for="f in features" :key="f.title" class="col-md-6 col-lg-3">
          <div class="info-card text-center h-100">
            <div class="fs-1 mb-2">{{ f.icon }}</div>
            <h6 class="fw-bold">{{ f.title }}</h6>
            <p class="small text-muted mb-0">{{ f.desc }}</p>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <!-- เวลาทำการ / ติดต่อ -->
        <div class="col-lg-6">
          <div class="info-card h-100">
            <h5 class="fw-bold mb-3">🕘 เวลาทำการ</h5>
            <ul class="list-unstyled mb-4">
              <li class="mb-1">จันทร์ - ศุกร์: <b>08:30 - 17:00 น.</b></li>
              <li class="mb-1">เสาร์: <b>09:00 - 15:00 น.</b></li>
              <li>อาทิตย์และวันหยุดนักขัตฤกษ์: <b>ปิดทำการ</b></li>
            </ul>

            <h5 class="fw-bold mb-3">📞 ติดต่อเรา</h5>
            <!-- แก้ข้อมูลด้านล่างให้ตรงกับของจริง -->
            <ul class="list-unstyled mb-0">
              <li class="mb-1">📍 ที่อยู่: ห้องสมุด</li>
              <li class="mb-1">☎️ โทร: 0X-XXXX-XXXX</li>
              <li>✉️ อีเมล: library@xxxx.com</li>
            </ul>
          </div>
        </div>

        <!-- กติกา -->
        <div class="col-lg-6">
          <div class="info-card h-100">
            <h5 class="fw-bold mb-3">📋 กติกาการยืม</h5>
            <ul class="rule-list mb-3">
              <li>ต้องสมัครสมาชิกและเข้าสู่ระบบก่อนจึงจะยืมได้</li>
              <li>เลือกระยะเวลายืมได้ <b>3 / 7 / 14 วัน</b></li>
              <li>หนังสือที่ถูกยืมอยู่จะยืมไม่ได้จนกว่าจะมีการคืน</li>
              <li>ต้องการต่อเวลา ให้ส่งคำขอขยายเวลาและรอพนักงานอนุมัติ</li>
              <li>คืนหนังสือที่เคาน์เตอร์ พนักงานจะเป็นผู้บันทึกการคืน</li>
            </ul>
            <router-link to="/clogin" class="btn btn-primary me-2">เข้าสู่ระบบ</router-link>
            <router-link to="/add_customer" class="btn btn-outline-primary">สมัครสมาชิก</router-link>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script>
export default {
  name: "AboutView",
  data() {
    return {
      features: [
        { icon: "🔎", title: "ค้นหาง่าย", desc: "ค้นหาตามชื่อเรื่อง ผู้แต่ง ประเภท และสำนักพิมพ์" },
        { icon: "📖", title: "ยืมออนไลน์", desc: "เลือกเล่มที่ว่างและเลือกระยะเวลายืมได้เอง" },
        { icon: "⏳", title: "ขยายเวลา", desc: "ส่งคำขอต่อเวลา เมื่อพนักงานอนุมัติแล้วกำหนดคืนจะเปลี่ยนให้" },
        { icon: "🟢", title: "ดูสถานะทันที", desc: "รู้ว่าเล่มไหนว่าง เล่มไหนถูกยืม และคาดว่าจะคืนวันไหน" }
      ]
    };
  }
};
</script>

<style scoped>
.about {
  --main: #4f46e5;
  --main-dark: #3730a3;
  --soft: #f5f6fb;
}
.about-hero {
  background: linear-gradient(135deg, var(--main-dark), var(--main) 60%, #7c3aed);
  color: #fff;
}
.section-title {
  font-weight: 700;
  display: inline-block;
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
.info-card {
  background: #fff;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
}
.rule-list {
  padding-left: 1.2rem;
}
.rule-list li {
  margin-bottom: 8px;
}
</style>