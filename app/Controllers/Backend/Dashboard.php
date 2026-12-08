<?php

namespace App\Controllers\Backend;

use App\Models\DisplayWindowModel;
use App\Models\DownloadModel;
use App\Models\NewsModel;
use App\Models\PopupModel;
use App\Models\SlideModel;

class Dashboard extends BackendController
{
    public const ACTIVITY_COLORS = [
        'login' => '#0e975f', 'create' => '#0e975f', 'restore' => '#0e975f',
        'update' => '#2563eb', 'permission_update' => '#2563eb', 'reorder' => '#2563eb',
        'delete' => '#dc2626', 'login_failed' => '#dc2626',
        'password_reset' => '#e0891b', 'password_change' => '#e0891b', 'unlock' => '#e0891b',
    ];

    public const SUBJECTS = [
        'news' => 'ข่าว', 'slides' => 'สไลด์', 'popups' => 'Popup', 'downloads' => 'ไฟล์ดาวน์โหลด',
        'users' => 'ผู้ใช้', 'site_settings' => 'ตั้งค่าเว็บไซต์', 'news_categories' => 'หมวดหมู่ข่าว',
        'download_categories' => 'หมวดหมู่ไฟล์', 'news_images' => 'รูปแกลเลอรี', 'news_attachments' => 'ไฟล์แนบข่าว',
    ];

    public function index()
    {
        $user = $this->user();
        $hour = (int) date('G');
        $can  = fn (string $code) => $this->auth->canViewPage($code);

        $actions = array_values(array_filter([
            $can('news') ? ['label' => 'เพิ่มข่าว', 'url' => site_url('backend/news/create'), 'icon' => 'newspaper', 'primary' => true] : null,
            $can('popups') ? ['label' => 'เพิ่ม Popup', 'url' => site_url('backend/popups/create'), 'icon' => 'window'] : null,
            $can('slides') ? ['label' => 'เพิ่มสไลด์', 'url' => site_url('backend/slides/create'), 'icon' => 'photo'] : null,
            $can('downloads') ? ['label' => 'อัปโหลดไฟล์', 'url' => site_url('backend/downloads/create'), 'icon' => 'arrow-up-tray'] : null,
        ]));

        if ($actions !== [] && ! in_array(true, array_column($actions, 'primary'), true)) {
            $actions[0]['primary'] = true;
        }

        $data = [
            'title'    => 'แดชบอร์ด',
            'greeting' => match (true) {
                $hour < 12 => 'สวัสดีตอนเช้า',
                $hour < 17 => 'สวัสดีตอนบ่าย',
                default    => 'สวัสดีตอนเย็น',
            },
            'name'        => trim((string) $user['first_name']) ?: $user['username'],
            'actions'     => $actions,
            'showSummary' => $can('dashboard'),
            'showLogs'    => $can('activity_logs'),
        ];

        if ($data['showSummary']) {
            $data += $this->summary();
        }

        if ($data['showLogs']) {
            $data['logs'] = db_connect()->table('activity_logs l')->select('l.*, u.username')
                ->join('users u', 'u.id = l.user_id', 'left')->where('l.action !=', 'logout')
                ->orderBy('l.id', 'desc')->limit(8)->get()->getResultArray();
        }

        return view('backend/dashboard', $data);
    }

    private function summary(): array
    {
        $now        = date('Y-m-d H:i:s');
        $monthStart = date('Y-m-01 00:00:00');
        $news       = static fn () => new NewsModel();

        $popupsShowing  = (new PopupModel())->whereStatus(DisplayWindowModel::STATUS_SHOWING)->countAllResults();
        $popupsExpiring = (new PopupModel())->whereStatus(DisplayWindowModel::STATUS_SHOWING)->where('end_date <=', date('Y-m-d', strtotime('+7 days')))->countAllResults();

        return [
            'stats' => [
                'published'      => $news()->where('status', 'published')->where('published_at <=', $now)->countAllResults(),
                'publishedMonth' => $news()->where('status', 'published')->where('published_at <=', $now)->where('published_at >=', $monthStart)->countAllResults(),
                'scheduled'      => $news()->where('status', 'published')->where('published_at >', $now)->countAllResults(),
                'drafts'         => $news()->where('status', 'draft')->countAllResults(),
                'popupsShowing'  => $popupsShowing,
                'popupsExpiring' => $popupsExpiring,
                'slidesShowing'  => (new SlideModel())->whereStatus(DisplayWindowModel::STATUS_SHOWING)->countAllResults(),
                'downloads'      => (new DownloadModel())->visible()->countAllResults(),
                'downloadTotal'  => (int) ((new DownloadModel())->selectSum('download_count')->first()['download_count'] ?? 0),
            ],
            'newsPerMonth' => $this->newsPerMonth(),
        ];
    }

    private function newsPerMonth(): array
    {
        $start  = date('Y-m-01', strtotime(date('Y-m-01') . ' -5 months'));
        $rows   = db_connect()->table('news')->select("DATE_FORMAT(published_at, '%Y-%m') AS ym, COUNT(*) AS n", false)
            ->where('status', 'published')->where('deleted_at', null)->where('published_at >=', $start)->where('published_at <=', date('Y-m-d H:i:s'))
            ->groupBy('ym')->get()->getResultArray();
        $counts = array_column($rows, 'n', 'ym');
        $result = [];

        for ($i = 0; $i < 6; $i++) {
            $ym       = date('Y-m', strtotime($start . " +{$i} months"));
            $result[] = (int) ($counts[$ym] ?? 0);
        }

        return $result;
    }
}
