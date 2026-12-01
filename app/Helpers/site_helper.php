<?php

use App\Models\SiteSettingModel;

if (! function_exists('site_locale')) {
    /**
     * ภาษาของหน้าบ้านตอนนี้ ('th' หรือ 'en')
     */
    function site_locale(): string
    {
        return service('request')->getLocale() === 'en' ? 'en' : 'th';
    }
}

if (! function_exists('t')) {
    /**
     * เลือกข้อความตามภาษา — ภาษาอังกฤษว่างจะใช้ภาษาไทยแทน
     */
    function t(string $th, ?string $en = null): string
    {
        return site_locale() === 'en' && $en !== null && $en !== '' ? $en : $th;
    }
}

if (! function_exists('loc')) {
    /**
     * อ่านฟิลด์ 2 ภาษาจากแถวข้อมูล เช่น loc($news, 'title') → title_en (ถ้ามี) หรือ title_th
     */
    function loc(array $row, string $field): string
    {
        $en = trim((string) ($row[$field . '_en'] ?? ''));

        return site_locale() === 'en' && $en !== '' ? $en : (string) ($row[$field . '_th'] ?? '');
    }
}

if (! function_exists('setting')) {
    function setting(string $key, ?string $default = null): ?string
    {
        $value = SiteSettingModel::value($key, null, site_locale());

        return $value === null || trim($value) === '' ? $default : $value;
    }
}

if (! function_exists('site_date')) {
    /**
     * วันที่สำหรับหน้าบ้าน: ไทย "5 พ.ค. 2569" / อังกฤษ "5 May 2026"
     */
    function site_date(?string $value, bool $long = false): string
    {
        if ($value === null || $value === '' || str_starts_with($value, '0000')) {
            return '';
        }

        $ts = strtotime($value);

        if (site_locale() === 'en') {
            return date($long ? 'j F Y' : 'j M Y', $ts);
        }

        static $short = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        static $full  = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        $month = (int) date('n', $ts) - 1;

        return date('j', $ts) . ' ' . ($long ? $full[$month] : $short[$month]) . ' ' . ((int) date('Y', $ts) + 543);
    }
}

if (! function_exists('news_url')) {
    function news_url(array $news): string
    {
        return site_url('news/' . rawurlencode((string) $news['slug']));
    }
}

if (! function_exists('tel_links')) {
    /**
     * แยกเบอร์โทรหลายเบอร์ ("038-683933 / 081-7323485") เป็นลิงก์ tel: ทีละเบอร์
     *
     * @return list<array{label: string, href: string}>
     */
    function tel_links(?string $phones): array
    {
        $links = [];

        foreach (preg_split('~\s*[/,]\s*~', trim((string) $phones)) ?: [] as $phone) {
            $digits = preg_replace('/[^0-9+]/', '', $phone);

            if ($phone !== '' && $digits !== '') {
                $links[] = ['label' => $phone, 'href' => 'tel:' . $digits];
            }
        }

        return $links;
    }
}

if (! function_exists('safe_url')) {
    /**
     * คืน URL เฉพาะ http/https เท่านั้น (กัน javascript: ฯลฯ)
     */
    function safe_url(?string $url): ?string
    {
        $url = trim((string) $url);

        return preg_match('~^https?://~i', $url) === 1 ? $url : null;
    }
}

if (! function_exists('file_badge')) {
    /**
     * ป้ายชนิดไฟล์และคลาสสีไอคอนตามนามสกุล
     *
     * @return array{label: string, class: string}
     */
    function file_badge(?string $extension, bool $isLink = false): array
    {
        if ($isLink) {
            return ['label' => 'URL', 'class' => 'ico-link'];
        }

        $ext = strtolower((string) $extension);

        return match ($ext) {
            'pdf'                 => ['label' => 'PDF', 'class' => 'ico-pdf'],
            'xls', 'xlsx'         => ['label' => 'XLS', 'class' => 'ico-xls'],
            'csv'                 => ['label' => 'CSV', 'class' => 'ico-csv'],
            'doc', 'docx', 'txt'  => ['label' => strtoupper($ext === 'txt' ? 'txt' : 'doc'), 'class' => 'ico-doc'],
            'ppt', 'pptx'         => ['label' => 'PPT', 'class' => 'ico-zip'],
            'jpg', 'png', 'webp'  => ['label' => 'IMG', 'class' => 'ico-img'],
            'mp4', 'mp3'          => ['label' => strtoupper($ext), 'class' => 'ico-media'],
            default               => ['label' => strtoupper($ext !== '' ? substr($ext, 0, 4) : 'FILE'), 'class' => 'ico-doc'],
        };
    }
}

if (! function_exists('is_new')) {
    /**
     * ลงไม่เกิน $days วัน → แสดงป้าย "ใหม่"
     */
    function is_new(?string $date, int $days = 7): bool
    {
        $ts = $date ? strtotime($date) : false;

        return $ts !== false && $ts <= time() && $ts >= strtotime('-' . $days . ' days');
    }
}

if (! function_exists('read_minutes')) {
    /**
     * เวลาอ่านโดยประมาณ (นาที) — ภาษาไทยไม่เว้นวรรคจึงนับจากจำนวนตัวอักษร (~700 ตัว/นาที)
     */
    function read_minutes(?string $html): int
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return max(1, (int) ceil(mb_strlen($text) / 700));
    }
}

if (! function_exists('new_badge')) {
    function new_badge(?string $date): string
    {
        return is_new($date) ? '<span class="new-badge">' . esc(t('ใหม่', 'NEW')) . '</span>' : '';
    }
}

if (! function_exists('ui_icon')) {
    /**
     * ไอคอนเส้น (SVG) สำหรับหน้าบ้าน: download / external / eye
     */
    function ui_icon(string $name): string
    {
        $paths = [
            'download' => '<path d="M12 3v12m0 0-4.5-4.5M12 15l4.5-4.5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
            'external' => '<path d="M14 4h6v6m0-6L10 14"/><path d="M19 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/>',
            'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        ];

        return '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
    }
}
