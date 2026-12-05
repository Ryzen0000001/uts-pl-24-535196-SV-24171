<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import api from '../api'
import { hariIni, tanggal } from '../format'

const props = defineProps({
  logs: { type: Array, default: () => [] },
})
const emit = defineEmits(['changed'])

const reminders = ref([])
const loading = ref(true)
const loadError = ref('')
const formError = ref('')
const notice = ref('')
const busy = ref(false)
let noticeTimer

const form = reactive({
  service_log_id: '',
  due_date: '',
  note: '',
})

const selectedLog = computed(
  () => props.logs.find((log) => log.id === Number(form.service_log_id)) ?? null,
)

// Jatuh tempo paling cepat 90 hari setelah tanggal servis acuan.
const minDue = computed(() => {
  if (!selectedLog.value) return hariIni()
  return tambahHari(selectedLog.value.serviced_at, 90)
})

function tambahHari(iso, jumlah) {
  const d = new Date(iso + 'T00:00:00')
  d.setDate(d.getDate() + jumlah)
  const bulan = String(d.getMonth() + 1).padStart(2, '0')
  const hari = String(d.getDate()).padStart(2, '0')
  return `${d.getFullYear()}-${bulan}-${hari}`
}

function sisaHari(iso) {
  const due = new Date(iso + 'T00:00:00')
  const now = new Date(hariIni() + 'T00:00:00')
  const selisih = Math.round((due - now) / 86400000)
  if (selisih < 0) return `terlewat ${Math.abs(selisih)} hari`
  if (selisih === 0) return 'jatuh tempo hari ini'
  return `${selisih} hari lagi`
}

function pilihLogPertama() {
  if (!form.service_log_id && props.logs.length) {
    form.service_log_id = props.logs[0].id
  }
}

watch(
  () => props.logs,
  () => pilihLogPertama(),
  { immediate: true },
)

watch(
  () => form.service_log_id,
  () => {
    form.due_date = minDue.value
    formError.value = ''
  },
)

async function load() {
  loading.value = true
  loadError.value = ''
  try {
    const { data } = await api.get('/service-reminders')
    reminders.value = data.data
  } catch (e) {
    if (e.response?.status !== 401) {
      loadError.value = 'Pengingat tidak bisa dimuat. Coba muat ulang.'
    }
  } finally {
    loading.value = false
  }
}

onMounted(load)

function showNotice(text) {
  notice.value = text
  clearTimeout(noticeTimer)
  noticeTimer = setTimeout(() => (notice.value = ''), 4000)
}

async function submit() {
  busy.value = true
  formError.value = ''
  notice.value = ''

  try {
    await api.post('/service-reminders', {
      service_log_id: Number(form.service_log_id),
      due_date: form.due_date,
      note: form.note.trim() || null,
    })
    form.note = ''
    showNotice('Pengingat disimpan.')
    await load()
    emit('changed')
  } catch (e) {
    const status = e.response?.status
    if (status === 422) {
      formError.value = e.response.data?.errors?.due_date?.[0] ?? 'Tanggal pengingat belum benar.'
    } else if (status === 409) {
      formError.value = e.response.data?.message ?? 'Pengingat bentrok dengan aturan yang ada.'
    } else if (status !== 401) {
      formError.value = 'Pengingat belum tersimpan. Coba lagi.'
    }
  } finally {
    busy.value = false
  }
}

async function selesai(reminder) {
  formError.value = ''
  try {
    await api.patch(`/service-reminders/${reminder.id}/selesai`)
    showNotice('Pengingat ditandai selesai.')
    await load()
    emit('changed')
  } catch (e) {
    if (e.response?.status === 409) {
      formError.value = e.response.data?.message ?? 'Pengingat sudah selesai.'
      await load()
    } else if (e.response?.status !== 401) {
      formError.value = 'Pengingat belum bisa diselesaikan. Coba lagi.'
    }
  }
}
</script>

<template>
  <section class="reminders" aria-labelledby="judul-pengingat">
    <div class="head">
      <h2 id="judul-pengingat">Pengingat servis berikutnya</h2>
      <p class="notice" role="status">{{ notice }}</p>
    </div>

    <p class="hint">
      Pengingat paling cepat 90 hari setelah servis, maksimal 3 yang aktif, dan satu
      pengingat untuk tiap catatan servis.
    </p>

    <form class="form" @submit.prevent="submit">
      <label>
        Catatan servis acuan
        <select v-model="form.service_log_id" required :disabled="!logs.length">
          <option value="" disabled>Pilih catatan servis</option>
          <option v-for="log in logs" :key="log.id" :value="log.id">
            {{ tanggal(log.serviced_at) }} — {{ log.motor }} — {{ log.service_type }}
          </option>
        </select>
      </label>

      <label>
        Jatuh tempo
        <input v-model="form.due_date" type="date" :min="minDue" required :disabled="!logs.length" />
        <small v-if="selectedLog">Paling cepat {{ tanggal(minDue) }} (90 hari setelah servis).</small>
      </label>

      <label>
        Catatan (opsional)
        <input v-model="form.note" type="text" maxlength="150" placeholder="mis. ganti oli berikutnya" />
      </label>

      <p v-if="formError" class="alert" role="alert">{{ formError }}</p>

      <button class="simpan" type="submit" :disabled="busy || !logs.length">
        {{ busy ? 'Menyimpan...' : 'Simpan pengingat' }}
      </button>
    </form>

    <p v-if="loading && !reminders.length">Memuat pengingat...</p>
    <p v-else-if="loadError" class="alert" role="alert">{{ loadError }}</p>
    <p v-else-if="!reminders.length" class="empty">Belum ada pengingat aktif.</p>

    <ul v-else class="list">
      <li v-for="reminder in reminders" :key="reminder.id">
        <span class="what">
          <strong>{{ reminder.service_log?.motor ?? 'Servis' }}</strong>
          <span class="sub">
            {{ reminder.service_log?.service_type }} · jatuh tempo
            {{ tanggal(reminder.due_date) }} ({{ sisaHari(reminder.due_date) }})
          </span>
          <span v-if="reminder.note" class="note">{{ reminder.note }}</span>
        </span>
        <button class="link" type="button" @click="selesai(reminder)">Tandai selesai</button>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.reminders {
  margin-top: 2.5rem;
  padding-top: 1.5rem;
  border-top: 2px solid var(--ink);
}

.head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.head h2 {
  font-size: 1.6rem;
}

.notice {
  font-weight: 700;
  min-height: 1.5em;
}

.hint {
  color: var(--muted);
  max-width: 60ch;
  margin: 0.4rem 0 1rem;
}

.form {
  display: grid;
  gap: 0.9rem;
  max-width: 34rem;
  margin-bottom: 1.5rem;
}

label {
  display: grid;
  gap: 0.3rem;
  font-weight: 600;
}

select,
input {
  font: inherit;
  padding: 0.55rem 0.65rem;
  border: 1px solid var(--line);
  background: #fff;
  color: var(--ink);
}

small {
  font-weight: 400;
  color: var(--muted);
}

.simpan {
  justify-self: start;
  font: inherit;
  font-weight: 700;
  padding: 0.6rem 1.2rem;
  border: 0;
  background: var(--ink);
  color: #fff;
  cursor: pointer;
}

.simpan:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.alert {
  color: #8a1c1c;
  font-weight: 600;
}

.empty {
  color: var(--muted);
}

.list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.list li {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.8rem 0;
  border-bottom: 1px solid var(--line);
}

.what {
  display: grid;
  gap: 0.1rem;
}

.sub {
  color: var(--muted);
  font-size: 0.95rem;
}

.note {
  font-size: 0.95rem;
  font-style: italic;
}
</style>
