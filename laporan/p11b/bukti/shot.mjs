// Tangkapan layar lewat Chrome DevTools Protocol (tanpa dependensi).
// Pemakaian: node shot.mjs <url> <keluaran.png> <token> <lebar> <tinggi>
import fs from 'node:fs'

const [, , url, out, token, lebar = '1440', tinggi = '1600'] = process.argv
const port = 9222

const tunggu = (ms) => new Promise((r) => setTimeout(r, ms))

async function daftarTarget() {
  for (let i = 0; i < 60; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${port}/json/list`)
      return await res.json()
    } catch {
      await tunggu(200)
    }
  }
  throw new Error('Chrome DevTools tidak merespons')
}

const target = (await daftarTarget()).find((t) => t.type === 'page')
const ws = new WebSocket(target.webSocketDebuggerUrl)
const pending = new Map()
let seq = 0

ws.onmessage = (ev) => {
  const msg = JSON.parse(ev.data)
  if (msg.id && pending.has(msg.id)) {
    const { resolve, reject } = pending.get(msg.id)
    pending.delete(msg.id)
    msg.error ? reject(new Error(JSON.stringify(msg.error))) : resolve(msg.result)
  }
}

await new Promise((resolve, reject) => {
  ws.onopen = resolve
  ws.onerror = reject
})

const kirim = (method, params = {}) =>
  new Promise((resolve, reject) => {
    const id = ++seq
    pending.set(id, { resolve, reject })
    ws.send(JSON.stringify({ id, method, params }))
  })

await kirim('Page.enable')
await kirim('Emulation.setDeviceMetricsOverride', {
  width: Number(lebar),
  height: Number(tinggi),
  deviceScaleFactor: 1,
  mobile: false,
})

// Tanam token sebelum aplikasi Vue dijalankan, seolah sudah login.
await kirim('Page.addScriptToEvaluateOnNewDocument', {
  source: `
    try {
      if (location.origin === 'http://localhost:8080') {
        localStorage.setItem('token', ${JSON.stringify(token)});
        localStorage.setItem('user', JSON.stringify({ name: 'Rizendy Affarin', email: 'demo@example.com' }));
      }
    } catch (e) {}
  `,
})

await kirim('Page.navigate', { url })
await tunggu(6000)

const shot = await kirim('Page.captureScreenshot', {
  format: 'png',
  captureBeyondViewport: true,
})
fs.writeFileSync(out, Buffer.from(shot.data, 'base64'))
ws.close()
console.log('tersimpan', out)
