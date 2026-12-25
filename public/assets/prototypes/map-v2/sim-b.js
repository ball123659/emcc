/*
 * ตัวจำลองข้อมูลสด สำหรับดู animation ของ Concept B — โหลดเฉพาะหน้า dev /dev/map-concept/b?sim=1
 * ไม่แก้ข้อมูล API จริง: คัดลอกข้อมูลที่โหลดมาแล้วในเบราว์เซอร์ ปรับค่า แล้วส่งเข้า api.ingest() เส้นทางเดียวกับตอน API ตอบกลับ
 */
(() => {
  'use strict';
  const wait = setInterval(() => { if (window.EMCCProto && window.EMCCProto.initialized) { clearInterval(wait); init(window.EMCCProto); } }, 100);

  function init(api) {
    const original = structuredClone(api.state.stations);
    const clone = () => structuredClone(api.state.stations);
    const send = stations => api.ingest({stations, generated_at: new Date().toISOString(), received_at: Math.floor(Date.now() / 1000), stale: false});
    const list = document.querySelector('[data-list]');
    const firstIn = (k, n = 1) => [...list.querySelectorAll('.sitem.s-' + k + ':not(.ghost)')].slice(0, n).map(li => li.dataset.id);
    const find = (arr, id) => arr.find(s => s.id === id);
    const limited = s => s.parameters.filter(p => Number(p.limit) > 0 && p.value !== '' && Number.isFinite(Number(p.value)));
    const fmt = v => String(Math.round(v * 10000) / 10000);
    const scale = (s, k) => limited(s).forEach(p => { p.value = fmt(Number(p.value) * k); });
    const toAlert = s => { s.status = 'alert'; const ps = limited(s); const t = ps.find(p => p.status === 'warning') || ps[0]; if (t) { t.status = 'alert'; t.value = fmt(Number(t.limit) * 1.08); } };
    const toNormal = s => { s.status = 'normal'; s.parameters.forEach(p => { if (p.status !== 'normal') p.status = 'normal'; if ((p.status === 'normal') && Number(p.limit) > 0 && Number(p.value) > Number(p.limit) * .8) p.value = fmt(Number(p.limit) * .62); }); };
    const toWarning = s => { s.status = 'warning'; const t = limited(s)[0]; if (t) { t.status = 'warning'; t.value = fmt(Number(t.limit) * .9); } };
    const target = () => api.state.activeId || firstIn('normal')[0];

    const S = {
      s1: ['1 ค่าเพิ่มขึ้น', d => { const s = find(d, target()); scale(s, 1.12); return s.name + ' ค่าทุกตัว +12%'; }],
      s2: ['2 ค่าลดลง', d => { const s = find(d, target()); scale(s, .85); return s.name + ' ค่าทุกตัว −15%'; }],
      s3: ['3 เฝ้าระวัง→เกินเกณฑ์', d => { const s = find(d, firstIn('warning')[0]); toAlert(s); return s.name + ' เฝ้าระวัง → เกินเกณฑ์'; }],
      s4: ['4 เกินเกณฑ์→ปกติ', d => { const s = find(d, firstIn('alert')[0]); toNormal(s); return s.name + ' เกินเกณฑ์ → ปกติ'; }],
      s5: ['5 หลายสถานีพร้อมกัน', d => {
        const [n1, n2] = firstIn('normal', 2), [w1] = firstIn('warning'), [a1] = firstIn('alert'), [o1, o2] = firstIn('offline', 2);
        [n1, n2].forEach(id => toWarning(find(d, id))); toAlert(find(d, w1)); if (a1) toNormal(find(d, a1)); [o1, o2].forEach(id => toNormal(find(d, id)));
        return 'ปกติ→เฝ้าระวัง 2, เฝ้าระวัง→เกิน 1, เกิน→ปกติ ' + (a1 ? 1 : 0) + ', ไม่ส่งข้อมูล→ปกติ 2';
      }],
      s6: ['6 สรุปจำนวน/แถบสัดส่วน', d => { firstIn('offline', 8).forEach(id => toNormal(find(d, id))); return 'ไม่ส่งข้อมูล → ปกติ 8 สถานี'; }],
      s7: ['7 ข้อมูลเหมือนเดิม', () => 'ส่งข้อมูลชุดเดิมซ้ำ'],
      s8: ['8 ระหว่างเลื่อน/เปิดรายละเอียด', d => {
        const id = firstIn('warning')[0]; const s = find(d, id); toAlert(s); scale(s, 1.05);
        const [n1] = firstIn('normal'); toWarning(find(d, n1));
        return s.name + ' (เปิดอยู่) → เกินเกณฑ์ ขณะรายการเลื่อนอยู่กลางรายการ';
      }],
      reset: ['↺ ข้อมูลเริ่มต้น', () => { send(structuredClone(original)); return null; }],
    };

    // แผงควบคุม
    const box = document.createElement('div'); box.className = 'sim'; box.setAttribute('aria-label', 'ตัวจำลองข้อมูลสด (dev)');
    const h = document.createElement('div'); h.className = 'sim-h'; h.textContent = 'ตัวจำลองข้อมูลสด (dev เท่านั้น)';
    const hs = document.createElement('span'); hs.textContent = 'ไม่แก้ข้อมูล API จริง'; h.append(hs);
    const bar = document.createElement('div'); bar.className = 'sim-b';
    const log = document.createElement('div'); log.className = 'sim-log'; log.setAttribute('role', 'status'); log.textContent = 'เลือกสถานการณ์เพื่อส่งข้อมูลชุดใหม่';
    Object.entries(S).forEach(([k, [label]]) => { const b = document.createElement('button'); b.type = 'button'; b.dataset.sim = k; b.textContent = label; b.addEventListener('click', () => run(k)); bar.append(b); });
    box.append(h, bar, log);
    document.querySelector('[data-stage]').append(box);
    window.L && L.DomEvent.disableClickPropagation(box);

    function run(k) {
      const scroller = list, before = scroller.scrollTop, sel = api.state.activeId;
      let msg;
      if (k === 'reset') { S.reset[1](); msg = 'กลับเป็นข้อมูลเริ่มต้น'; }
      else { const d = clone(); msg = S[k][1](d); send(d); }
      const ch = api.lastChange || {};
      // นับ animation ที่กำลังเล่นหลังส่งข้อมูล (ข้อมูลเหมือนเดิมต้องเป็น 0)
      setTimeout(() => {
        const n = document.getAnimations().filter(a => a.playState === 'running').length;
        log.textContent = msg + ' · ' + (ch.identical ? 'ข้อมูลเหมือนเดิม: ไม่ render' : 'สถานีที่เปลี่ยน ' + (ch.changed || 0) + ' · สถานะเปลี่ยน ' + (ch.status || 0)) +
          ' · animation ' + n + ' · scroll ' + before + '→' + scroller.scrollTop + (sel ? ' · ยังเลือก ' + (api.state.activeId === sel ? 'สถานีเดิม' : 'สถานีอื่น') : '');
        window.EMCCSimLast = {k, animations: n, identical: !!ch.identical, scrollBefore: before, scrollAfter: scroller.scrollTop, selectedKept: sel === api.state.activeId};
      }, 60);
    }
    window.EMCCSim = {run};
  }
})();
