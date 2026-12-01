<?php
/*
 * ร่างนโยบายคุกกี้ — ตารางด้านล่างต้องตรงกับที่เว็บใช้จริง (ถ้าเพิ่มคุกกี้/ที่เก็บข้อมูลใหม่ ต้องแก้ที่นี่ด้วย)
 * ต้องให้ฝ่ายกฎหมาย / DPO ของ กนอ. ตรวจทานก่อนเผยแพร่
 */
$rows = [
    // [ชื่อ, ประเภท, ชนิด, หน้าที่, อายุ]
    ['emcc_lang', 'necessary', t('คุกกี้', 'Cookie'), t('จำภาษาที่คุณกดเลือก (ไทย / อังกฤษ)', 'Remembers the language you chose (Thai / English)'), t('1 ปี', '1 year')],
    ['emcc.consent', 'necessary', 'Local Storage', t('จำการตั้งค่าคุกกี้ของคุณ เพื่อไม่ต้องถามซ้ำ', 'Remembers your cookie choice so we do not ask again'), t('จนกว่าจะลบ', 'Until deleted')],
    ['emcc_session', 'necessary', t('คุกกี้', 'Cookie'), t('เฉพาะเจ้าหน้าที่ที่เข้าสู่ระบบจัดการเว็บไซต์ — ใช้ยืนยันตัวตนและป้องกันการปลอมคำขอ (CSRF) ผู้เข้าชมทั่วไปจะไม่ได้รับคุกกี้นี้', 'Staff who sign in to the management system only — keeps you signed in and protects against forged requests (CSRF). Visitors never receive it.'), t('จนปิดเบราว์เซอร์ / 2 ชั่วโมง', 'Browser session / 2 hours')],
    ['emcc.site.theme', 'preferences', 'Local Storage', t('จำโหมดสีที่เลือก (สว่าง / มืด / ตามเครื่อง)', 'Remembers your color mode (light / dark / device)'), t('จนกว่าจะลบ', 'Until deleted')],
    ['emcc.popup.skip', 'preferences', 'Local Storage', t('จำว่าคุณติ๊ก "ไม่ต้องแสดงอีกวันนี้" ที่ป๊อปอัป', 'Remembers that you ticked "Don\'t show again today" on pop-ups'), t('ถึงสิ้นวัน', 'Until end of day')],
];
$types = [
    'necessary'   => [t('จำเป็น', 'Strictly necessary'), 'green'],
    'preferences' => [t('การตั้งค่า', 'Preferences'), 'purple'],
];
?>
<?= $this->extend('layouts/site') ?>

<?= $this->section('content') ?>
<?= view('site/partials/banner', [
    'heading' => t('นโยบายคุกกี้', 'Cookie Policy'),
    'text'    => t('เว็บไซต์นี้ใช้คุกกี้เท่าที่จำเป็นต่อการใช้งานเท่านั้น ไม่มีคุกกี้โฆษณาหรือติดตามพฤติกรรม', 'This website only uses cookies needed for it to work. No advertising or tracking cookies.'),
    'crumbs'  => [[t('นโยบายคุกกี้', 'Cookie Policy'), null]],
]) ?>

<div class="page-wrap">
    <div class="container">
        <article class="article-body policy policy-wide">
            <h2><?= esc(t('คุกกี้คืออะไร', 'What are cookies?')) ?></h2>
            <p><?= esc(t('คุกกี้และ Local Storage คือข้อมูลขนาดเล็กที่เว็บไซต์บันทึกไว้ในเบราว์เซอร์ของคุณ เพื่อจดจำการตั้งค่าหรือทำให้เว็บไซต์ทำงานได้ถูกต้อง', 'Cookies and Local Storage are small pieces of data a website stores in your browser to remember settings or to make it work properly.')) ?></p>

            <div class="cookie-summary">
                <div class="cookie-sum ok"><strong>✓</strong><span><?= esc(t('ใช้คุกกี้ที่จำเป็นและคุกกี้การตั้งค่า', 'Strictly necessary and preference storage only')) ?></span></div>
                <div class="cookie-sum no"><strong>✕</strong><span><?= esc(t('ไม่มีคุกกี้วิเคราะห์ / โฆษณา / ติดตามข้ามเว็บไซต์', 'No analytics, advertising or cross-site tracking cookies')) ?></span></div>
                <div class="cookie-sum no"><strong>✕</strong><span><?= esc(t('ไม่ส่งข้อมูลให้บุคคลภายนอก', 'No data shared with third parties')) ?></span></div>
            </div>

            <h2><?= esc(t('รายการคุกกี้และข้อมูลที่บันทึก', 'Cookies and storage we use')) ?></h2>
            <div class="table-scroll">
                <table class="cookie-table">
                    <thead><tr><th scope="col"><?= esc(t('ชื่อ', 'Name')) ?></th><th scope="col"><?= esc(t('ประเภท', 'Category')) ?></th><th scope="col"><?= esc(t('ชนิด', 'Type')) ?></th><th scope="col"><?= esc(t('หน้าที่', 'Purpose')) ?></th><th scope="col"><?= esc(t('อายุ', 'Duration')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as [$name, $type, $kind, $purpose, $life]): ?>
                        <tr><td><code><?= esc($name) ?></code></td><td><span class="chip mini <?= $types[$type][1] ?>"><?= esc($types[$type][0]) ?></span></td><td><?= esc($kind) ?></td><td><?= esc($purpose) ?></td><td class="nowrap"><?= esc($life) ?></td></tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>

            <h2><?= esc(t('การจัดการคุกกี้', 'Managing cookies')) ?></h2>
            <ul>
                <li><strong><?= esc(t('จำเป็น', 'Strictly necessary')) ?>:</strong> <?= esc(t('ปิดไม่ได้ เพราะเว็บไซต์ต้องใช้เพื่อทำงานตามที่คุณสั่ง', 'Cannot be switched off because the website needs them to do what you ask.')) ?></li>
                <li><strong><?= esc(t('การตั้งค่า', 'Preferences')) ?>:</strong> <?= esc(t('เลือกเปิดหรือปิดได้ ถ้าปิด เว็บไซต์ยังใช้งานได้ปกติ แต่จะไม่จำโหมดสีและการปิดป๊อปอัปของคุณ', 'Optional. If off, the website still works, but it will not remember your color mode or pop-up choices.')) ?></li>
                <li><?= esc(t('คุณยังลบคุกกี้ทั้งหมดได้จากการตั้งค่าของเบราว์เซอร์', 'You can also delete all cookies from your browser settings.')) ?></li>
            </ul>
            <p><button type="button" class="btn btn-primary" data-cookie-settings><?= esc(t('เปลี่ยนการตั้งค่าคุกกี้', 'Change cookie settings')) ?></button></p>
            <p class="muted"><?= esc(t('ดูเพิ่มเติม:', 'See also:')) ?> <a href="<?= site_url('privacy-policy') ?>"><?= esc(t('นโยบายความเป็นส่วนตัว', 'Privacy Policy')) ?></a></p>
        </article>
    </div>
</div>
<?= $this->endSection() ?>
