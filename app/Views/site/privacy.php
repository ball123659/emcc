<?php
/*
 * ร่างนโยบายความเป็นส่วนตัว — เขียนจากสิ่งที่เว็บไซต์เก็บจริง
 * ต้องให้ฝ่ายกฎหมาย / เจ้าหน้าที่คุ้มครองข้อมูลส่วนบุคคล (DPO) ของ กนอ. ตรวจทานก่อนเผยแพร่
 */
$email   = setting('email');
$phones  = tel_links(setting('phone'));
$address = setting('address');
$updated = '1 ธันวาคม 2569';
$updatedEn = '1 December 2026';
?>
<?= $this->extend('layouts/site') ?>

<?= $this->section('content') ?>
<?= view('site/partials/banner', [
    'heading' => t('นโยบายความเป็นส่วนตัว', 'Privacy Policy'),
    'text'    => t('ศูนย์ EMCC ให้ความสำคัญกับข้อมูลส่วนบุคคลของผู้ใช้งาน ตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562', 'EMCC respects your personal data in accordance with Thailand\'s Personal Data Protection Act B.E. 2562 (2019).'),
    'crumbs'  => [[t('นโยบายความเป็นส่วนตัว', 'Privacy Policy'), null]],
]) ?>

<div class="page-wrap">
    <div class="container policy-layout">
        <nav class="policy-toc" aria-label="<?= esc(t('สารบัญ', 'Contents'), 'attr') ?>">
            <strong><?= esc(t('สารบัญ', 'Contents')) ?></strong>
            <a href="#p1">1. <?= esc(t('ข้อมูลที่เราเก็บ', 'Data we collect')) ?></a>
            <a href="#p2">2. <?= esc(t('วัตถุประสงค์', 'Purposes')) ?></a>
            <a href="#p3">3. <?= esc(t('การเปิดเผยข้อมูล', 'Disclosure')) ?></a>
            <a href="#p4">4. <?= esc(t('ระยะเวลาเก็บรักษา', 'Retention')) ?></a>
            <a href="#p5">5. <?= esc(t('ความปลอดภัย', 'Security')) ?></a>
            <a href="#p6">6. <?= esc(t('สิทธิของคุณ', 'Your rights')) ?></a>
            <a href="#p7">7. <?= esc(t('ติดต่อเรา', 'Contact us')) ?></a>
        </nav>

        <article class="article-body policy">
            <p class="policy-updated"><?= esc(t('ปรับปรุงล่าสุด ' . $updated, 'Last updated ' . $updatedEn)) ?></p>
            <p class="lead"><?= esc(t('เว็บไซต์นี้เป็นเว็บไซต์เผยแพร่ข้อมูลข่าวสารและเอกสารของศูนย์เฝ้าระวังและควบคุมคุณภาพสิ่งแวดล้อม (EMCC) การนิคมอุตสาหกรรมแห่งประเทศไทย ผู้เข้าชมทั่วไปไม่ต้องสมัครสมาชิกหรือกรอกข้อมูลส่วนบุคคลใด ๆ', 'This website publishes news and documents of the Environmental Monitoring & Control Center (EMCC), Industrial Estate Authority of Thailand. Visitors do not need to register or provide any personal data.')) ?></p>

            <h2 id="p1">1. <?= esc(t('ข้อมูลที่เราเก็บ', 'Data we collect')) ?></h2>
            <ul>
                <li><?= esc(t('ข้อมูลทางเทคนิคที่เบราว์เซอร์ส่งมาโดยอัตโนมัติ เช่น หมายเลข IP ชนิดเบราว์เซอร์ และหน้าที่เข้าชม ซึ่งถูกบันทึกในบันทึกการทำงานของเครื่องแม่ข่าย (server log)', 'Technical data sent automatically by your browser, such as IP address, browser type and pages visited, recorded in server logs.')) ?></li>
                <li><?= esc(t('ค่าที่ใช้ป้องกันการนับยอดเข้าชมข่าวและยอดดาวน์โหลดซ้ำ — เก็บเป็นค่าแฮชของหมายเลข IP (ไม่ใช่ IP จริง) เป็นเวลา 1 ชั่วโมง', 'A hashed (not raw) IP value used for 1 hour to avoid double-counting news views and downloads.')) ?></li>
                <li><?= esc(t('คุกกี้และข้อมูลในเบราว์เซอร์สำหรับจดจำการตั้งค่า (ภาษา โหมดสี) — ดูรายละเอียดใน', 'Cookies and browser storage to remember your settings (language, color mode) — see the')) ?> <a href="<?= site_url('cookie-policy') ?>"><?= esc(t('นโยบายคุกกี้', 'Cookie Policy')) ?></a></li>
                <li><?= esc(t('เว็บไซต์นี้ไม่มีแบบฟอร์มรับข้อมูลจากผู้เข้าชม และไม่ใช้เครื่องมือวิเคราะห์หรือโฆษณาของบุคคลภายนอก', 'This website has no visitor forms and uses no third-party analytics or advertising tools.')) ?></li>
                <li><?= esc(t('สำหรับเจ้าหน้าที่ที่เข้าสู่ระบบจัดการเว็บไซต์: ชื่อผู้ใช้ ชื่อ-นามสกุล อีเมล เบอร์โทร ตำแหน่ง และบันทึกการใช้งานในระบบ', 'For staff who sign in to manage the website: username, name, email, phone, position and activity logs.')) ?></li>
            </ul>

            <h2 id="p2">2. <?= esc(t('วัตถุประสงค์ในการใช้ข้อมูล', 'Purposes')) ?></h2>
            <ul>
                <li><?= esc(t('ให้บริการเว็บไซต์และแสดงผลตามการตั้งค่าที่คุณเลือก', 'To operate the website and display it according to your settings')) ?></li>
                <li><?= esc(t('รักษาความปลอดภัย ป้องกันการโจมตี และตรวจสอบปัญหาของระบบ', 'To keep the website secure, prevent attacks and troubleshoot')) ?></li>
                <li><?= esc(t('จัดทำสถิติภาพรวม เช่น ยอดเข้าชมข่าวและยอดดาวน์โหลด โดยไม่ระบุตัวบุคคล', 'To produce aggregate statistics such as news views and downloads, without identifying individuals')) ?></li>
            </ul>
            <p><?= esc(t('ฐานทางกฎหมาย: การปฏิบัติหน้าที่ในการดำเนินภารกิจเพื่อประโยชน์สาธารณะของหน่วยงาน และประโยชน์โดยชอบด้วยกฎหมายในการดูแลความปลอดภัยของระบบ', 'Legal basis: performance of a task carried out in the public interest, and legitimate interest in keeping the system secure.')) ?></p>

            <h2 id="p3">3. <?= esc(t('การเปิดเผยข้อมูล', 'Disclosure')) ?></h2>
            <p><?= esc(t('เราไม่ขาย ไม่ให้เช่า และไม่เปิดเผยข้อมูลของคุณแก่บุคคลภายนอก เว้นแต่เป็นไปตามที่กฎหมายกำหนดหรือตามคำสั่งของหน่วยงานที่มีอำนาจ', 'We do not sell, rent or disclose your data to third parties, except as required by law or by order of a competent authority.')) ?></p>

            <h2 id="p4">4. <?= esc(t('ระยะเวลาเก็บรักษา', 'Retention')) ?></h2>
            <ul>
                <li><?= esc(t('ค่าป้องกันการนับซ้ำ: 1 ชั่วโมง', 'Anti double-count value: 1 hour')) ?></li>
                <li><?= esc(t('คุกกี้ภาษา: 1 ปี หรือจนกว่าคุณจะลบ', 'Language cookie: 1 year or until you delete it')) ?></li>
                <li><?= esc(t('บันทึกของเครื่องแม่ข่ายและบันทึกการใช้งานของเจ้าหน้าที่: ตามระยะเวลาที่หน่วยงานและกฎหมายกำหนด', 'Server logs and staff activity logs: as required by the agency and applicable law')) ?></li>
            </ul>

            <h2 id="p5">5. <?= esc(t('ความปลอดภัยของข้อมูล', 'Security')) ?></h2>
            <p><?= esc(t('เว็บไซต์ใช้การเชื่อมต่อแบบเข้ารหัส (HTTPS) จำกัดสิทธิ์การเข้าถึงระบบจัดการเฉพาะเจ้าหน้าที่ที่ได้รับอนุญาต เก็บรหัสผ่านแบบเข้ารหัส และตรวจไวรัสไฟล์ทุกไฟล์ก่อนเผยแพร่', 'The website uses encrypted connections (HTTPS), restricts the management system to authorised staff, stores passwords hashed, and virus-scans every file before publishing.')) ?></p>

            <h2 id="p6">6. <?= esc(t('สิทธิของเจ้าของข้อมูล', 'Your rights')) ?></h2>
            <p><?= esc(t('คุณมีสิทธิขอเข้าถึง ขอสำเนา ขอแก้ไข ขอลบ ขอระงับการใช้ คัดค้านการประมวลผล และร้องเรียนต่อสำนักงานคณะกรรมการคุ้มครองข้อมูลส่วนบุคคล ตามที่ พ.ร.บ.คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 กำหนด', 'You have the rights to access, obtain a copy, rectify, erase, restrict, object, and to lodge a complaint with the Personal Data Protection Committee under the PDPA.')) ?></p>

            <h2 id="p7">7. <?= esc(t('ติดต่อเรา', 'Contact us')) ?></h2>
            <div class="callout">
                <strong><?= esc(t('ศูนย์เฝ้าระวังและควบคุมคุณภาพสิ่งแวดล้อม (EMCC)', 'Environmental Monitoring & Control Center (EMCC)')) ?></strong>
                <?php if ($address): ?><p><?= nl2br(esc($address)) ?></p><?php endif ?>
                <?php if ($phones !== []): ?><p>📞 <?php foreach ($phones as $i => $p): ?><?= $i > 0 ? ' / ' : '' ?><a href="<?= esc($p['href'], 'attr') ?>"><?= esc($p['label']) ?></a><?php endforeach ?></p><?php endif ?>
                <?php if ($email): ?><p>✉ <a href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a></p><?php endif ?>
            </div>
        </article>
    </div>
</div>
<?= $this->endSection() ?>
