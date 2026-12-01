<?php
$phones = tel_links(setting('phone'));
$email  = setting('email');

$systems = [
    ['CEMS', '🏭', 'c-purple', t('ตรวจวัดการระบายอากาศเสียจากปล่อง', 'Stack air emission monitoring'), t('ตรวจวัดการระบายอากาศเสียจากปล่อง เช่น SO₂, NOx, CO, O₂, Dust และ Flow', 'Stack air emission monitoring such as SO₂, NOx, CO, O₂, dust and flow.'), ['SO₂', 'NOx', 'CO', 'O₂', 'Dust', 'Flow']],
    ['WPMS', '💧', 'c-blue', t('ติดตามคุณภาพน้ำทิ้งจากโรงงาน', 'Factory wastewater monitoring'), t('ติดตามข้อมูลน้ำทิ้งจากโรงงาน เช่น pH, COD, BOD, TSS และ Flow', 'Wastewater monitoring such as pH, COD, BOD, TSS and flow.'), ['pH', 'COD', 'BOD', 'TSS', 'Flow']],
    ['POMS', '📡', 'c-green', t('ระบบส่งข้อมูลกลาง', 'Central data system'), t('รวมข้อมูลตรวจวัดจากระบบส่งข้อมูลกลาง เพื่อติดตามสถานะและข้อมูลย้อนหลัง', 'Central data aggregation for status tracking and historical values.'), [t('สถานะ', 'Status'), t('ย้อนหลัง', 'History')]],
];
$steps = [
    ['📟', t('ตรวจวัดที่โรงงาน', 'Measure at factory'), t('อุปกรณ์ CEMS/WPMS วัดค่าการระบายแบบต่อเนื่อง', 'CEMS/WPMS devices measure emissions continuously.')],
    ['🗄️', t('ส่งเข้าฐานข้อมูลกลาง', 'Send to central DB'), t('ข้อมูลถูกส่งผ่านระบบ POMS เข้าสู่ฐานข้อมูลของหน่วยงาน', 'Data is transmitted via POMS into the agency database.')],
    ['⚖️', t('ประมวลผลและเทียบเกณฑ์', 'Process & compare'), t('ระบบเปรียบเทียบกับค่ามาตรฐานและกำหนดสถานะ', 'The system compares values with standards and sets a status.')],
    ['🔔', t('แสดงผลและแจ้งเตือน', 'Display & alert'), t('แสดงบนแผนที่ พร้อมแจ้งเตือนเมื่อพบค่าผิดปกติ', 'Shown on the map with alerts on abnormal readings.')],
];
?>
<?= $this->extend('layouts/site') ?>

<?= $this->section('content') ?>
<?= view('site/partials/banner', [
    'heading' => t('เกี่ยวกับศูนย์เฝ้าระวังและควบคุมคุณภาพสิ่งแวดล้อม', 'About the Environmental Monitoring & Control Center'),
    'text'    => t('ศูนย์กลางการเผยแพร่และติดตามข้อมูลการระบายมลพิษจากโรงงานในพื้นที่นิคมอุตสาหกรรม เพื่อความโปร่งใสและการมีส่วนร่วมของทุกภาคส่วน', 'A central hub for publishing and monitoring industrial emission data from factories in industrial estates — for transparency and participation from all sectors.'),
    'crumbs'  => [[t('เกี่ยวกับ', 'About'), null]],
]) ?>

<!-- พันธกิจ -->
<section class="ab-mission">
    <div class="container ab-mission-grid">
        <div class="ab-mission-text">
            <span class="ab-kicker"><?= esc(t('พันธกิจของเรา', 'Our mission')) ?></span>
            <h2><?= esc(t('เรามีหน้าที่อะไร', 'What we do')) ?></h2>
            <div class="ab-points">
                <div class="ab-point">
                    <span class="ab-point-ico c-purple" aria-hidden="true">🧭</span>
                    <div>
                        <h3><?= esc(t('รวบรวมข้อมูลไว้ในที่เดียว', 'One place for all data')) ?></h3>
                        <p><?= esc(t('ศูนย์ฯ ทำหน้าที่รวบรวมข้อมูลการตรวจวัดการระบายมลพิษจากโรงงานหลายระบบ ทั้งอากาศเสียจากปล่อง (CEMS) น้ำทิ้ง (WPMS) และระบบส่งข้อมูลกลาง (POMS) มาแสดงผลบนเว็บไซต์เดียว พร้อมแผนที่และข้อมูลย้อนหลัง', 'The center aggregates emission monitoring data from multiple factory systems — stack air (CEMS), wastewater (WPMS) and central data (POMS) — into a single portal with a map and historical records.')) ?></p>
                    </div>
                </div>
                <div class="ab-point">
                    <span class="ab-point-ico c-green" aria-hidden="true">🎯</span>
                    <div>
                        <h3><?= esc(t('เป้าหมาย', 'Our goal')) ?></h3>
                        <p><?= esc(t('เป้าหมายคือการทำให้ข้อมูลด้านสิ่งแวดล้อมเข้าถึงได้ง่าย โปร่งใส และช่วยให้เจ้าหน้าที่ตอบสนองต่อเหตุการณ์ผิดปกติได้อย่างรวดเร็ว', 'Our goal is to make environmental data easy to access and transparent, and to help officers respond quickly to abnormal events.')) ?></p>
                        <div class="ab-tags">
                            <span>✓ <?= esc(t('เข้าถึงง่าย', 'Accessible')) ?></span>
                            <span>✓ <?= esc(t('โปร่งใส', 'Transparent')) ?></span>
                            <span>✓ <?= esc(t('ตอบสนองรวดเร็ว', 'Fast response')) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ab-orbit" aria-hidden="true">
            <div class="ab-orbit-ring r1"></div>
            <div class="ab-orbit-ring r2"></div>
            <div class="ab-orbit-core"><img src="<?= base_url('assets/img/ieat-logo.png') ?>" alt=""><span>EMCC</span></div>
            <div class="ab-orbit-spin">
                <?php foreach ($systems as $i => [$code, $emoji]): ?>
                <span class="ab-sat s<?= $i ?>"><span><b><?= $emoji ?></b><?= esc($code) ?></span></span>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</section>

<!-- ตัวเลข -->
<section class="stats">
    <div class="container stats-grid">
        <div class="stat"><strong data-count="126">126</strong><span><?= esc(t('โรงงานในระบบ', 'Factories')) ?></span></div>
        <div class="stat"><strong data-count="5">5</strong><span><?= esc(t('นิคมอุตสาหกรรม', 'Industrial estates')) ?></span></div>
        <div class="stat"><strong data-count="3">3</strong><span><?= esc(t('ระบบตรวจวัด', 'Monitoring systems')) ?></span></div>
        <div class="stat"><strong>24/7</strong><span><?= esc(t('ติดตามต่อเนื่อง', 'Continuous monitoring')) ?></span></div>
    </div>
</section>

<!-- ระบบตรวจวัด -->
<section class="section">
    <div class="container">
        <div class="section-head center">
            <span class="ab-kicker"><?= esc(t('ระบบที่เชื่อมต่อ', 'Connected systems')) ?></span>
            <h2><?= esc(t('ระบบตรวจวัดที่รวมไว้', 'Integrated monitoring systems')) ?></h2>
            <p><?= esc(t('รวมข้อมูลจากหลายระบบของโรงงานไว้ในที่เดียว เน้นค่าการระบายและสถานะตามเกณฑ์', 'Multiple factory systems in one place, focused on emission values and threshold status.')) ?></p>
        </div>
        <div class="ab-sys-grid">
            <?php foreach ($systems as [$code, $emoji, $color, $short, $desc, $params]): ?>
            <article class="ab-sys">
                <div class="ab-sys-top <?= $color ?>">
                    <span class="ab-sys-emoji" aria-hidden="true"><?= $emoji ?></span>
                    <span class="ab-sys-code"><?= esc($code) ?></span>
                </div>
                <div class="ab-sys-body">
                    <h3><?= esc($short) ?></h3>
                    <p><?= esc($desc) ?></p>
                    <div class="ab-params">
                        <?php foreach ($params as $param): ?><span><?= esc($param) ?></span><?php endforeach ?>
                    </div>
                </div>
            </article>
            <?php endforeach ?>
        </div>
    </div>
</section>

<!-- การเดินทางของข้อมูล -->
<section class="section how">
    <div class="container">
        <div class="section-head center">
            <span class="ab-kicker"><?= esc(t('ขั้นตอน', 'The process')) ?></span>
            <h2><?= esc(t('ข้อมูลเดินทางอย่างไร', 'How the data flows')) ?></h2>
            <p><?= esc(t('ตั้งแต่อุปกรณ์ตรวจวัดที่โรงงาน จนถึงการแสดงผลบนเว็บไซต์', 'From sensors at the factory to display on the website')) ?></p>
        </div>
        <ol class="ab-flow" data-flow>
            <?php foreach ($steps as $i => [$emoji, $title, $text]): ?>
            <li class="ab-step" style="--i:<?= $i ?>">
                <span class="ab-step-num" aria-hidden="true"><span><?= $emoji ?></span><b><?= $i + 1 ?></b></span>
                <h4><?= esc($title) ?></h4>
                <p><?= esc($text) ?></p>
            </li>
            <?php endforeach ?>
        </ol>
    </div>
</section>

<!-- ติดต่อ -->
<section class="section">
    <div class="container">
        <div class="contact-card ab-cta">
            <div>
                <h3><?= esc(t('ติดต่อสอบถามเพิ่มเติม', 'Get in touch')) ?></h3>
                <?php if ($phones !== []): ?>
                <p>📞 <?php foreach ($phones as $i => $p): ?><?= $i > 0 ? ' / ' : '' ?><a href="<?= esc($p['href'], 'attr') ?>"><?= esc($p['label']) ?></a><?php endforeach ?></p>
                <?php endif ?>
                <?php if ($email): ?><p>✉ <a href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a></p><?php endif ?>
            </div>
            <div class="contact-actions">
                <a class="btn btn-primary" href="<?= site_url('downloads') ?>"><?= esc(t('ศูนย์ดาวน์โหลด', 'Downloads Center')) ?></a>
                <a class="btn btn-outline" href="<?= site_url('news') ?>"><?= esc(t('ข่าวสารและกิจกรรม', 'News & Activities')) ?></a>
                <a class="btn btn-outline" href="<?= site_url('contact') ?>"><?= esc(t('ติดต่อเรา', 'Contact us')) ?></a>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
