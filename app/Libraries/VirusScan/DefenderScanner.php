<?php

namespace App\Libraries\VirusScan;

use Config\Emcc;

class DefenderScanner extends ProcessScanner
{
    protected function command(string $absolutePath): array
    {
        return [
            self::binary(),
            '-Scan', '-ScanType', '3',
            '-File', $absolutePath,
            '-DisableRemediation',
        ];
    }

    /**
     * path ของ MpCmdRun.exe: ใช้ค่าใน config ถ้ามีไฟล์จริง ไม่งั้นหาเวอร์ชันล่าสุดใน
     * C:\ProgramData\Microsoft\Windows Defender\Platform\<version>\ (Windows Server
     * มักติดตั้งที่นี่ และชื่อโฟลเดอร์เปลี่ยนทุกครั้งที่ Defender อัปเดตตัวเอง)
     */
    public static function binary(?string $platformDir = null): string
    {
        $configured = config(Emcc::class)->defenderBinary;
        if ($configured !== '' && is_file($configured)) {
            return $configured;
        }

        $platformDir ??= (getenv('ProgramData') ?: 'C:\\ProgramData') . '\\Microsoft\\Windows Defender\\Platform';
        $best = null;
        $bestVersion = '';
        foreach (glob(rtrim($platformDir, '\\/') . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [] as $dir) {
            $exe = $dir . DIRECTORY_SEPARATOR . 'MpCmdRun.exe';
            if (! is_file($exe)) {
                continue;
            }
            $version = preg_replace('/[^0-9.].*$/', '', basename($dir));
            if ($best === null || version_compare($version, $bestVersion, '>')) {
                [$best, $bestVersion] = [$exe, $version];
            }
        }

        return $best ?? $configured;
    }

    protected function interpret(int $exitCode): ScanResult
    {
        return match ($exitCode) {
            0       => ScanResult::Clean,
            2       => ScanResult::Infected,
            default => ScanResult::Failed,
        };
    }
}
