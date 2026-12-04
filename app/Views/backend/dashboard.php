<?php
use App\Controllers\Backend\Dashboard;
use App\Libraries\ActivityLogger;

$can = static fn (string $code) => service('auth')->canViewPage($code);
// การ์ดสถิติ: กดไปหน้าจัดการได้ถ้ามีสิทธิ์หน้านั้น
$statOpen  = static fn (string $page, string $color) => $can($page)
    ? '<a class="stat ' . $color . ' is-link" href="' . esc(site_url('backend/' . $page), 'attr') . '">'
    : '<div class="stat ' . $color . '">';
$statClose = static fn (string $page) => $can($page) ? '</a>' : '</div>';
?>
<?= $this->extend('layouts/backend') ?>
<?= $this->section('content') ?>
<div class="welcome">
    <h2><?= esc($greeting) ?>, คุณ<?= esc($name) ?></h2>
    <p>วัน<?= esc(thai_weekday()) ?>ที่ <?= esc(th_date(date('Y-m-d'))) ?> · ยินดีต้อนรับสู่ระบบจัดการเว็บไซต์ EMCC</p>
    <?php if ($actions): ?>
    <div class="welcome-actions">
        <?php foreach ($actions as $a): ?>
        <a href="<?= esc($a['url'], 'attr') ?>"<?= ! empty($a['primary']) ? ' class="is-primary"' : '' ?>><?= icon($a['icon']) ?> <?= esc($a['label']) ?></a>
        <?php endforeach ?>
    </div>
    <?php endif ?>
</div>

<?php if ($showSummary): ?>
<div class="stats">
    <?= $statOpen('news', 'c-purple') ?>
        <div class="stat-label"><span class="stat-ico"><?= icon('newspaper') ?></span> ข่าวที่เผยแพร่แล้ว</div>
        <div class="stat-value"><span data-count="<?= (int) $stats['published'] ?>"><?= number_format($stats['published']) ?></span></div>
        <div class="stat-desc c-primary">เดือนนี้ <?= number_format($stats['publishedMonth']) ?> ข่าว</div>
        <?= sparkline($newsPerMonth) ?>
    <?= $statClose('news') ?>
    <?= $statOpen('news', 'c-blue') ?>
        <div class="stat-label"><span class="stat-ico"><?= icon('clock') ?></span> ข่าวตั้งเวลา / ร่าง</div>
        <div class="stat-value"><span data-count="<?= (int) $stats['scheduled'] ?>"><?= number_format($stats['scheduled']) ?></span> / <span data-count="<?= (int) $stats['drafts'] ?>"><?= number_format($stats['drafts']) ?></span></div>
        <div class="stat-desc">รอเผยแพร่ตามวันที่ตั้งไว้ / ยังไม่เผยแพร่</div>
    <?= $statClose('news') ?>
    <?= $statOpen('popups', 'c-amber') ?>
        <div class="stat-label"><span class="stat-ico"><?= icon('window') ?></span> Popup ที่กำลังแสดง</div>
        <div class="stat-value"><span data-count="<?= (int) $stats['popupsShowing'] ?>"><?= number_format($stats['popupsShowing']) ?></span></div>
        <div class="stat-desc <?= $stats['popupsExpiring'] > 0 ? 'c-warning' : 'c-success' ?>"><?= $stats['popupsExpiring'] > 0 ? number_format($stats['popupsExpiring']) . ' รายการจะหมดอายุใน 7 วัน' : 'ไม่มีรายการใกล้หมดอายุ' ?></div>
    <?= $statClose('popups') ?>
    <?= $statOpen('slides', 'c-green') ?>
        <div class="stat-label"><span class="stat-ico"><?= icon('photo') ?></span> สไลด์ที่กำลังแสดง</div>
        <div class="stat-value"><span data-count="<?= (int) $stats['slidesShowing'] ?>"><?= number_format($stats['slidesShowing']) ?></span></div>
    <?= $statClose('slides') ?>
    <?= $statOpen('downloads', 'c-pink') ?>
        <div class="stat-label"><span class="stat-ico"><?= icon('arrow-down-tray') ?></span> ไฟล์ดาวน์โหลด</div>
        <div class="stat-value"><span data-count="<?= (int) $stats['downloads'] ?>"><?= number_format($stats['downloads']) ?></span></div>
        <div class="stat-desc c-primary">ดาวน์โหลดรวม <?= number_format($stats['downloadTotal']) ?> ครั้ง</div>
    <?= $statClose('downloads') ?>
</div>
<?php endif ?>

<?php if ($showLogs): ?>
<section class="card dash-activity">
    <header class="card-header"><h2 class="card-title">ความเคลื่อนไหวล่าสุด</h2><a href="<?= site_url('backend/activity-logs') ?>">ดูทั้งหมด</a></header>
    <div class="card-body">
        <?php if ($logs === []): ?>
        <div class="empty-note">ยังไม่มีความเคลื่อนไหว</div>
        <?php else: ?>
        <div class="timeline">
            <?php foreach ($logs as $log): ?>
            <div class="timeline-item" style="--dot: <?= esc(Dashboard::ACTIVITY_COLORS[$log['action']] ?? '#8b84a0', 'attr') ?>">
                <div class="timeline-time" title="<?= esc(th_datetime($log['created_at']), 'attr') ?>"><?= esc(time_ago($log['created_at'])) ?></div>
                <div class="timeline-text">
                    <strong><?= esc($log['username'] ?? 'ไม่ทราบผู้ใช้') ?></strong>
                    <?= esc(ActivityLogger::ACTIONS[$log['action']] ?? $log['action']) ?>
                    <?php if ($log['subject_type'] && isset(Dashboard::SUBJECTS[$log['subject_type']]) && ! in_array($log['action'], ['login', 'logout', 'login_failed'], true)): ?><?= esc(Dashboard::SUBJECTS[$log['subject_type']]) ?><?php endif ?>
                    <?php if ($log['description'] && $log['action'] !== 'login'): ?><span class="muted">· <?= esc(mb_strimwidth($log['description'], 0, 60, '…')) ?></span><?php endif ?>
                </div>
            </div>
            <?php endforeach ?>
        </div>
        <?php endif ?>
    </div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
