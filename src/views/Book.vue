<template>
  <div class="container mt-4">
    <h2 class="mb-3">รายการหนังสือ</h2>

    <div class="mb-3">
      <button class="btn btn-primary" @click="openAddModal">Add+</button>
    </div>

    <table class="table table-bordered table-striped">
      <thead class="table-primary">
        <tr>
          <th>ID</th>
          <th>ชื่อเรื่อง</th>
          <th>ผู้แต่ง</th>
          <th>ประเภท</th>
          <th>สำนักพิมพ์</th>
          <th>สถานะ</th>
          <th>การให้ยืม</th>
          <th>รูปภาพ</th>
          <th>การจัดการ</th>
        </tr>
      </thead> 
      <tbody>
        <tr v-for="book in books" :key="book.book_id">
          <td>{{ book.book_id }}</td>
          <td>{{ book.title }}</td>
          <td>{{ book.author }}</td>
          <td>{{ book.type_name }}</td>
          <td>{{ book.publisher_name }}</td>
          <td>
            <span v-if="book.status === 'borrowed'" class="badge bg-danger">ถูกยืมแล้ว</span>
            <span v-else class="badge bg-success">ว่าง</span>
          </td>
          <td>
            <span v-if="book.is_active == 1" class="badge bg-primary">เปิดให้ยืม</span>
            <span v-else class="badge bg-secondary">ปิดให้ยืม</span>
          </td>
          <td>
            <img
              v-if="book.image"
              :src="'http://localhost/library_book/php_api/uploads/' + book.image"
              width="100"
            />
          </td>
          <td>
            <button class="btn btn-warning btn-sm me-2" @click="openEditModal(book)">
              แก้ไข
            </button>
            <button class="btn btn-danger btn-sm" @click="deleteBook(book.book_id)">
              ลบ
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <div v-if="loading" class="text-center"><p>กำลังโหลดข้อมูล...</p></div>
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <!-- Modal ใช้ทั้งเพิ่ม / แก้ไข -->
    <div class="modal fade" id="editModal" tabindex="-1">
      <div class="modal-dialog modal-md">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ isEditMode ? "แก้ไขหนังสือ" : "เพิ่มหนังสือใหม่" }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="saveBook">
              <div class="mb-3">
                <label class="form-label">ชื่อเรื่อง</label>
                <input v-model="editForm.title" type="text" class="form-control" required />
              </div>
              <div class="mb-3">
                <label class="form-label">ผู้แต่ง</label>
                <input v-model="editForm.author" type="text" class="form-control" required />
              </div>
              <div class="mb-3">
                <label class="form-label">ประเภท</label>
                <select v-model="editForm.type_id" class="form-select" required>
                  <option value="" disabled>-- เลือกประเภท --</option>
                  <option v-for="t in types" :key="t.type_id" :value="t.type_id">
                    {{ t.type_name }}
                  </option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">สำนักพิมพ์</label>
                <select v-model="editForm.publisher_id" class="form-select" required>
                  <option value="" disabled>-- เลือกสำนักพิมพ์ --</option>
                  <option v-for="p in publishers" :key="p.publisher_id" :value="p.publisher_id">
                    {{ p.publisher_name }}
                  </option>
                </select>
              </div>

              <!-- เปิด/ปิดให้ยืม แสดงเฉพาะตอนแก้ไข -->
              <div class="mb-3" v-if="isEditMode">
                <label class="form-label">การให้ยืม</label>
                <select v-model="editForm.is_active" class="form-select">
                  <option value="1">เปิดให้ยืม</option>
                  <option value="0">ปิดให้ยืม</option>
                </select>
              </div>

              <div class="mb-3">
                <label class="form-label">รูปภาพ</label>
                <!-- ✅ required เฉพาะตอนเพิ่มหนังสือ -->
                <input
                  type="file"
                  @change="handleFileUpload"
                  class="form-control"
                  :required="!isEditMode"
                />

                <!-- แสดงรูปเดิมเฉพาะตอนแก้ไข -->
                <div v-if="isEditMode && editForm.image">
                  <p class="mt-2">รูปเดิม:</p>
                  <img
                    :src="'http://localhost/library_book/php_api/uploads/' + editForm.image"
                    width="100"
                  />
                </div>
              </div>

              <button type="submit" class="btn btn-success">
                {{ isEditMode ? "บันทึกการแก้ไข" : "บันทึกหนังสือใหม่" }}
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted } from "vue";

export default {
  name: "BookList",
  setup() {
    const books = ref([]);
    const types = ref([]);        // รายการประเภท (ใช้ใน dropdown)
    const publishers = ref([]);   // รายการสำนักพิมพ์ (ใช้ใน dropdown)
    const loading = ref(true);
    const error = ref(null);
    const isEditMode = ref(false); // ✅ เช็คโหมด
    const editForm = ref({
      book_id: null,
      title: "",
      author: "",
      type_id: "",
      publisher_id: "",
      is_active: "1",
      image: ""
    });
    const newImageFile = ref(null);
    let modalInstance = null;

    // โหลดข้อมูลหนังสือ
    const fetchBooks = async () => {
      try {
        const res = await fetch("http://localhost/library_book/php_api/api_book.php");
        const data = await res.json();
        books.value = data.success ? data.data : [];
      } catch (err) {
        error.value = err.message;
      } finally {
        loading.value = false;
      }
    };

    // โหลดประเภท + สำนักพิมพ์ สำหรับ dropdown
    const fetchOptions = async () => {
      try {
        const resType = await fetch("http://localhost/library_book/php_api/api_book.php?list=type");
        const dataType = await resType.json();
        types.value = dataType.success ? dataType.data : [];

        const resPub = await fetch("http://localhost/library_book/php_api/api_book.php?list=publisher");
        const dataPub = await resPub.json();
        publishers.value = dataPub.success ? dataPub.data : [];
      } catch (err) {
        error.value = err.message;
      }
    };

    // เปิด Modal สำหรับเพิ่มหนังสือ
    const openAddModal = () => {
      isEditMode.value = false;
      editForm.value = {
        book_id: null,
        title: "",
        author: "",
        type_id: "",
        publisher_id: "",
        is_active: "1",
        image: ""
      };
      newImageFile.value = null;

      const modalEl = document.getElementById("editModal");
      modalInstance = new window.bootstrap.Modal(modalEl);
      modalInstance.show();

      // ✅ รีเซ็ตค่า input file ให้ไม่แสดงชื่อไฟล์ค้าง
      const fileInput = modalEl.querySelector('input[type="file"]');
      if (fileInput) fileInput.value = "";
    };

    // เปิด Modal สำหรับแก้ไขหนังสือ
    const openEditModal = (book) => {
      isEditMode.value = true;
      editForm.value = { ...book, is_active: String(book.is_active) };
      newImageFile.value = null;
      const modalEl = document.getElementById("editModal");
      modalInstance = new window.bootstrap.Modal(modalEl);
      modalInstance.show();
    };

    const handleFileUpload = (event) => {
      newImageFile.value = event.target.files[0];
    };

    // ✅ ใช้ฟังก์ชันเดียวในการเพิ่ม / แก้ไข
    const saveBook = async () => {
      const formData = new FormData();
      formData.append("action", isEditMode.value ? "update" : "add");
      if (isEditMode.value) {
        formData.append("book_id", editForm.value.book_id);
        formData.append("is_active", editForm.value.is_active);
      }
      formData.append("title", editForm.value.title);
      formData.append("author", editForm.value.author);
      formData.append("type_id", editForm.value.type_id);
      formData.append("publisher_id", editForm.value.publisher_id);
      if (newImageFile.value) formData.append("image", newImageFile.value);

      try {
        const res = await fetch("http://localhost/library_book/php_api/api_book.php", {
          method: "POST",
          body: formData
        });
        const result = await res.json();
        if (result.message) {
          alert(result.message);
          fetchBooks();
          modalInstance.hide();
        } else if (result.error) {
          alert(result.error);
        }
      } catch (err) {
        alert(err.message);
      }
    };

    // ลบหนังสือ
    const deleteBook = async (id) => {
      if (!confirm("คุณแน่ใจหรือไม่ที่จะลบหนังสือนี้?")) return;

      const formData = new FormData();
      formData.append("action", "delete");
      formData.append("book_id", id);

      try {
        const res = await fetch("http://localhost/library_book/php_api/api_book.php", {
          method: "POST",
          body: formData
        });
        const result = await res.json();
        if (result.message) {
          alert(result.message);
          books.value = books.value.filter((b) => b.book_id !== id);
        } else if (result.error) {
          alert(result.error);
        }
      } catch (err) {
        alert(err.message);
      }
    };

    onMounted(() => {
      fetchBooks();
      fetchOptions();
    });

    return {
      books,
      types,
      publishers,
      loading,
      error,
      editForm,
      isEditMode,
      openAddModal,
      openEditModal,
      handleFileUpload,
      saveBook,
      deleteBook
    };
  }
};
</script>