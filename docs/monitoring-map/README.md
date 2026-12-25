# แผนที่สถานีตรวจวัด

หน้าแรกเรียก `GET /api/monitoring-map` ผ่าน PHP proxy แล้วแสดงสถานีด้วย Leaflet และ markercluster ซึ่งติดตั้งไฟล์ไว้ใน `public/assets/vendor` ไม่ต้อง build หรือใช้ Node.js

## ตั้งค่า

ตั้งค่าต่อไปนี้ใน `.env` ของเซิร์ฟเวอร์ ห้าม commit คีย์ลง repository:

```dotenv
emcc.mapApiUrl = 'https://example.invalid/emcc-api/v1/latest'
emcc.mapApiKey = 'ใส่คีย์จริงที่นี่'
emcc.mapCacheTtl = 300
emcc.mapRefreshSeconds = 300
emcc.mapTileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'
```

API ต้องส่ง `success: true` และ `data` เป็น array ตามโครงสร้างที่ตรวจสอบแล้ว PHP ต้องมี extension `curl` และเขียน `writable/cache` ได้ การติดตั้งและเริ่มเว็บให้ดู [LOCAL_SETUP.md](../LOCAL_SETUP.md) ค่าเวลาเป็นวินาที ปรับได้ตั้งแต่ 30 ถึง 86400

Proxy จะส่งคีย์ทาง header ไปยัง API เท่านั้น และเก็บข้อมูลที่ผ่านการตรวจใน `writable/cache/monitoring-map.json` ล็อก request และเขียนไฟล์ชั่วคราวก่อน rename หาก upstream ตอบไม่ได้หรือ JSON ไม่ถูกต้องจะใช้ข้อมูลล่าสุดที่เคยรับสำเร็จพร้อมแจ้งเตือน หากไม่มี cache จะตอบ HTTP 503 ไม่ใส่รายละเอียดข้อผิดพลาดหรือคีย์ใน response โดยเวลาที่แสดงใช้ `generated_at` จาก API

**ข้อจำกัดสำคัญ:** endpoint ที่ได้รับเป็น HTTP ธรรมดา ดังนั้นคีย์และข้อมูลระหว่างเซิร์ฟเวอร์กับ upstream ไม่ได้เข้ารหัส ควรให้ผู้ดูแล API จัด HTTPS ก่อนใช้งานจริง นอกจากนี้การเผยแพร่ข้อมูลจุดตรวจวัดผ่าน proxy สาธารณะต้องอยู่ในขอบเขตสิทธิ์ที่เจ้าของ API อนุญาต

ค่าเริ่มต้นของ tile ใช้ OpenStreetMap แสดง attribution ในแผนที่และไม่ได้ prefetch tile ผู้ดูแลต้องตรวจ [นโยบายการใช้ tile](https://operations.osmfoundation.org/policies/tiles/) และความเหมาะสมของปริมาณผู้ใช้ก่อนเปิดจริง สามารถเปลี่ยน URL ผ่าน `emcc.mapTileUrl` โดยรักษา attribution ให้ตรงกับผู้ให้บริการ (ค่าเริ่มต้นรองรับ attribution ของ OpenStreetMap)

## ความหมายข้อมูล

API ที่ตรวจส่งข้อมูล **รายสถานี** ระบุ `STA_SerialCode`, ชื่อสถานี, ผู้ประกอบการ, พื้นที่ `STA_City`/`STA_Location`, ประเภท `STA_Target`, พิกัด, วันเวลา, สถานะ และรายการ parameter พร้อมค่า/หน่วย/เกณฑ์เมื่อมี ระบบแสดงสถานะจาก API เท่านั้น `normal`, `warning`, `alert`, `offline`; ค่าอื่นแสดงไม่ทราบสถานะ จำนวนทั้งหมดเป็นจำนวนสถานี ไม่ใช่จำนวนโรงงาน จำนวนแต่ละสถานะนับตามตัวกรองชื่อ พื้นที่ และประเภท โดยรวมสถานีที่ไม่มีพิกัดด้วย พร้อมแจ้งจำนวนที่ไม่มีพิกัด

API ที่ได้รับไม่มีรหัสโรงงานที่ยืนยันการรวมสถานี, เขต/แขวงแบบมาตรฐาน, ที่อยู่เต็ม หรือ URL หน้ารายละเอียด หน่วยของบาง parameter เป็น null จึงไม่แสดงหน่วยที่ไม่มี ไม่อนุมานโรงงานเดียวกันจากชื่อหรือพิกัด และใช้ฟิลด์พื้นที่ที่มีจริงแทนตัวกรองเขต สถานีพิกัดเดียวกันยังเป็นคนละสถานีและให้ cluster จัดการ พิกัดไม่ถูกต้องจะไม่วาง marker

## ไฟล์ที่เกี่ยวข้อง

- `app/Config/Routes.php`, `app/Controllers/MonitoringMap.php`, `app/Libraries/MonitoringMapFeed.php`: route, proxy, adapter และ cache
- `app/Views/site/home.php`, `public/assets/js/monitoring-map.js`, `public/assets/css/monitoring-map.css`: ส่วนแผนที่และหน้าจอ
- `public/assets/vendor/leaflet`, `public/assets/vendor/markercluster`: libraries และ licenses
- `tests/Unit/MonitoringMapFeedTest.php`: ทดสอบการแปลงข้อมูล
- `.env.example`: ตัวอย่างชื่อ config ไม่มีคีย์จริง

## ผลตรวจในเครื่อง 2 ธันวาคม 2569

- API จริงตอบ HTTP 200 และ proxy แสดงข้อมูล 124 สถานี ณ เวลาที่ตรวจ; ไฟล์ CSS/JS ตอบ HTTP 200
- PHPUnit adapter 3 tests / 17 assertions ผ่าน: ข้อมูลจริงรูปแบบสถานี, ค่า 0, ไม่มีพิกัด, พิกัดผิด, สถานะไม่รู้จัก และ ID ซ้ำ/พิกัดซ้ำ
- ทดสอบ proxy แบบแยกด้วย upstream จำลอง: ข้อมูลปกติ, cache hit, JSON ผิดรูปแบบ, upstream ล่มทั้งมีและไม่มี cache และข้อมูลว่าง ผ่าน
- Chrome headless: แสดงแผนที่จาก API จริง, ค้นหา, เลือกสถานะ, หน้าจอกว้าง 390px ไม่มี horizontal overflow; fixture ทดสอบ popup ค่า 0, สถานะทั้งห้า, ป้องกัน HTML ในชื่อ และ error state ผ่าน
- Chrome headless: เรียก callback refresh แล้วตรวจว่า viewport ไม่เปลี่ยน และตรวจการเปิด fullscreen สำเร็จ
- ยังไม่ได้รอ refresh ครบช่วง 5 นาทีจริง ทดสอบการคลิก/ลากด้วย touch บนอุปกรณ์จริง หรือโหลดพร้อมกันหลาย request จึงไม่สรุปว่าผ่านกรณีเหล่านั้น
