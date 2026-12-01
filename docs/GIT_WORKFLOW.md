# ทำงานสองคนด้วย Git และ GitHub

`main` เป็นฐานร่วมของทีม Ball ใช้ `dev/ball` ส่วน PFU ใช้ `dev/pfu` ตัวอย่างคำสั่งด้านล่างใช้ `dev/pfu` ถ้าคุณคือ Ball ให้เปลี่ยนเป็น `dev/ball` ทุกจุด ทำงานทีละเรื่องต่อ branch เพื่อให้ PR รีวิวได้ง่าย

## 1. ก่อน pull หรือเริ่มงาน

เปิด PowerShell ที่โฟลเดอร์ repo แล้วเช็ก branch, ไฟล์ค้าง และข้อมูลล่าสุดจาก GitHub

```powershell
git status --short --branch
git branch -vv
git fetch origin
git log --oneline HEAD..origin/dev/pfu
git log --oneline HEAD..origin/main
```

สองคำสั่ง `git log` ให้รันเมื่ออยู่บน `dev/pfu` ถ้าอยู่ผิด branch ให้ตรวจไฟล์ที่แก้ค้างก่อนสลับด้วย `git switch dev/pfu` หากคำสั่ง `fetch` ล้มเหลว ให้แก้การเชื่อมต่อแล้วรันใหม่ก่อนอ่านผล เพราะ Git อาจยังแสดงข้อมูลจากการ fetch รอบก่อน

- `git fetch origin` อัปเดตข้อมูล branch จาก GitHub โดยไม่เอางานเข้ามารวมกับไฟล์ที่กำลังแก้
- ถ้า `git status` มีไฟล์ค้าง ให้ตรวจและ commit งานที่ตั้งใจเก็บก่อน sync
- ถ้า `git branch -vv` แสดง upstream ผิด ให้ตั้งด้วย `git branch --set-upstream-to=origin/dev/pfu dev/pfu`
- ถ้า log ของ `origin/main` แสดง commit ให้ดูว่าเป็นงานไหนด้วย `git show <commit>` โดยแทน `<commit>` ด้วยรหัสจริง

## 2. อัปเดต branch ของตัวเองจาก GitHub และจาก main

เมื่อ working tree สะอาด ให้รันทีละคำสั่ง

```powershell
git switch dev/pfu
git pull --ff-only origin dev/pfu
git merge origin/main
git status --short --branch
```

`pull --ff-only` เอา commit ล่าสุดจาก branch ของคุณเข้ามา ถ้าประวัติในเครื่องกับ GitHub แยกกัน คำสั่งจะหยุด ให้ตรวจด้วย `git log --left-right --oneline HEAD...origin/dev/pfu` และตกลงวิธีรวมงานกับคนที่ push ก่อน จากนั้น `git merge origin/main` นำงานที่เข้า `main` แล้วมาไว้บน branch ของคุณ

ถ้า merge เจอ conflict ให้ใช้ `git status` ดูไฟล์ที่ชน เปิดไฟล์แล้วแก้ให้เก็บผลที่ตั้งใจ ใช้ `git add --` ตามด้วย path ของไฟล์ที่แก้และ `git merge --continue` ถ้าต้องการยกเลิก merge ที่ยังทำไม่เสร็จ ใช้ `git merge --abort` แล้วตรวจสถานะอีกครั้ง

หลังรับงานที่แก้ `composer.lock` ให้รัน `composer install` ถ้ามี migration ใหม่ ให้รัน `php spark migrate --all` กับฐาน dev ของตัวเอง

## 3. แก้งานและ commit

```powershell
git status --short
git diff
# เปลี่ยน path ตัวอย่างเป็นไฟล์ที่ต้องการส่ง
git add -- app/Views/site/contact.php
git diff --cached --check
git diff --cached
git commit -m "Update contact page"
```

`git diff --cached` คือรายการที่จะเข้า commit จริง ตรวจว่าไม่มีรหัสผ่าน ค่าจาก `.env` หรือไฟล์อัปโหลดติดไป หากมีไฟล์ใหม่ที่ยังไม่ได้ add ให้ดูจาก `git status --short`

## 4. ก่อน push ให้เช็ก main อีกรอบ

```powershell
git status --short --branch
git fetch origin
git log --oneline HEAD..origin/dev/pfu
git log --oneline HEAD..origin/main
```

ถ้ามี commit ใหม่บน `origin/dev/pfu` ให้ sync ตามขั้นตอน 2 ถ้ามี commit ใหม่บน `origin/main` ให้รัน `git merge origin/main` และแก้ conflict ถ้ามี หลัง sync เสร็จ ให้ตรวจสิ่งที่จะเข้า PR

```powershell
git diff --check origin/main...HEAD
git diff --stat origin/main...HEAD
git log --oneline origin/main..HEAD
```

ถ้าขั้นตอนตรวจแจ้งปัญหา ให้แก้และ commit ก่อน push จากนั้นทดสอบหน้าที่เปลี่ยนและรัน `composer test` เมื่อมี [ฐานข้อมูลทดสอบแยก](LOCAL_SETUP.md#7-ตั้งฐานแยกถ้าจะรัน-phpunit)

```powershell
git push origin dev/pfu
```

ถ้า push ถูกปฏิเสธเพราะ remote มีงานใหม่ ให้ fetch และตรวจใหม่ตามขั้นตอน 2 หลีกเลี่ยง force push บน branch ที่ใช้ร่วมกับ PR

## 5. เปิด PR และเริ่มงานถัดไป

บน GitHub เปิด PR โดยเลือก `base: main` และ `compare: dev/pfu` หรือ `dev/ball` ตามคนส่ง ระบุสิ่งที่แก้และผลทดสอบ แล้วให้อีกคนรีวิวกับรอ CI ถ้าจะใช้ branch ชื่อคนซ้ำ ให้ใช้ **Create a merge commit** เพื่อให้ประวัติของ branch เข้า `main` และเก็บ branch ชื่อคนไว้ใช้ต่อ

หลัง PR merge แล้ว ให้กลับไปทำขั้นตอน 1–2 ก่อนเริ่มงานถัดไป ถ้าต้องการอัปเดต branch `main` ในเครื่องเพื่อเปิดดู ให้ทำเมื่อ working tree สะอาด

```powershell
git switch main
git pull --ff-only origin main
git switch dev/pfu
```
