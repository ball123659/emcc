# ติดตั้ง EMCC บนเครื่อง dev ตั้งแต่ต้น

ตัวอย่างใช้ Windows PowerShell และ GitHub repo `ball123659/emcc` ถ้าติดตั้งไว้แล้ว ให้ใช้โฟลเดอร์เดิมและเปิด [คู่มือ Git](GIT_WORKFLOW.md) เพื่ออัปเดต

## 1. เตรียมเครื่อง

ติดตั้ง Git, PHP 8.3 ขึ้นไป, Composer และเลือก MySQL 8.0.16 ขึ้นไปหรือ MariaDB 10.4 ขึ้นไป เปิดบริการฐานข้อมูลก่อนทำขั้นตอนถัดไป ตรวจว่า PowerShell เห็นเครื่องมือและ PHP ตัวเดียวกับที่ต้องการใช้

```powershell
git --version
php --version
php --ini
php -m
composer --version
```

ตรวจ extension `mysqli`, `mbstring`, `intl`, `fileinfo`, `gd` (รองรับ WebP), `zip`, `exif` และ `openssl` ถ้าหายไปให้แก้ `php.ini` ตาม path ที่ `php --ini` แสดง

## 2. Clone และเลือก branch ของตัวเอง

```powershell
git clone https://github.com/ball123659/emcc.git
cd emcc
git switch --track origin/dev/pfu
git status --short --branch
composer install
```

ตัวอย่างนี้ใช้ `dev/pfu` สำหรับอีกคน ส่วน Ball ใช้ `git switch --track origin/dev/ball` ถ้า branch ในเครื่องมีอยู่แล้ว ใช้ `git switch dev/pfu` หรือ `git switch dev/ball` ได้เลย บัญชี GitHub ของแต่ละคนต้องมีสิทธิ์เขียน repo เพื่อ push

## 3. สร้างฐานข้อมูลในเครื่อง

เปิด phpMyAdmin, HeidiSQL หรือ SQL client ด้วยบัญชีผู้ดูแลฐานข้อมูลในเครื่อง แล้วรันคำสั่งนี้กับฐาน dev ค่าว่างสำหรับติดตั้งครั้งแรก

```sql
CREATE DATABASE webemcc CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER 'emcc'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_YOUR_LOCAL_PASSWORD';
GRANT ALL PRIVILEGES ON webemcc.* TO 'emcc'@'127.0.0.1';
```

เปลี่ยนรหัสตัวอย่างก่อนรัน ถ้ามีฐานหรือผู้ใช้อยู่แล้ว ให้ตรวจชื่อและสิทธิ์จาก SQL client ก่อนเลือกใช้หรือสร้างชื่อใหม่ ขั้นตอนนี้ใช้ migrations สร้างตารางในฐานเปล่า

## 4. สร้างและแก้ `.env`

ถ้ายังไม่มี `.env` ให้คัดลอกจากไฟล์ตัวอย่าง

```powershell
Copy-Item .env.example .env
```

เปิด `.env` แล้วแก้ค่าที่มีอยู่ให้ตรงกับเครื่อง

```dotenv
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = 127.0.0.1
database.default.port = 3306
database.default.database = webemcc
database.default.username = emcc
database.default.password = 'REPLACE_WITH_YOUR_LOCAL_PASSWORD'
database.default.DBDriver = MySQLi

emcc.virusScanner = none
```

ค่า `none` ใช้กรณีพัฒนาบนเครื่องเท่านั้น การตั้ง scanner บนเซิร์ฟเวอร์ให้ดู [คู่มือ production](DEPLOY.md) เก็บ `.env` และรหัสผ่านไว้ในเครื่อง

## 5. สร้าง key, migration และข้อมูลตั้งต้น

```powershell
php spark key:generate
php spark migrate --all
php spark db:seed DatabaseSeeder
php spark emcc:check
```

รันตามลำดับ หากคำสั่งใดขึ้น error ให้แก้ก่อนรันขั้นต่อไป การสร้าง key และ seed ในชุดนี้ใช้กับการติดตั้งครั้งแรก ส่วนการอัปเดตของเดิมตามปกติใช้ migration

## 6. เปิดเว็บและลองใช้งาน

```powershell
php spark serve
```

1. เปิด `http://localhost:8080/` ดูหน้าบ้าน
2. เปิด `http://localhost:8080/backend` เข้าหลังบ้านด้วยบัญชี dev เริ่มต้น `developer` / `passwordemcc` แล้วเปลี่ยนรหัสตามที่ระบบกำหนด
3. ลองสร้างข่าวร่างในหลังบ้าน แล้วตรวจว่าไม่แสดงต่อผู้เยี่ยมชมทั่วไป หลังเผยแพร่แล้วให้ลองเปิดจากหน้าบ้าน
4. กด Ctrl+C ที่ PowerShell เพื่อหยุดเว็บ

ถ้าพอร์ต 8080 ถูกใช้ ให้รัน `php spark serve --port 8081` และแก้ `app.baseURL` ให้ใช้พอร์ตเดียวกัน ถ้าฐานข้อมูลเชื่อมไม่ได้ ให้ตรวจว่าบริการฐานข้อมูลรันอยู่ และตรวจ host, port, ชื่อฐาน, ผู้ใช้กับรหัสใน `.env`

## 7. ตั้งฐานแยกถ้าจะรัน PHPUnit

สร้างฐานเปล่าชื่อ `emcc_test` แล้วกำหนด `database.tests.hostname`, `database.tests.port`, `database.tests.database`, `database.tests.username`, `database.tests.password` และ `database.tests.DBDriver = MySQLi` ใน `.env` ใช้บัญชีที่มีสิทธิ์บนฐานทดสอบ เทสต์จะล้างและสร้างตารางใหม่ จึงต้องใช้ฐานคนละตัวกับ `webemcc` และ production

```powershell
composer test
```
