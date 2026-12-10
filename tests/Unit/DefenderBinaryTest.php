<?php

namespace Tests\Unit;

use App\Libraries\VirusScan\DefenderScanner;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Emcc;

/**
 * @internal
 */
final class DefenderBinaryTest extends CIUnitTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/defender_' . bin2hex(random_bytes(4));
        foreach (['4.18.23070.1004-0', '4.18.23080.2006-0', '4.18.23090.1-0'] as $v) {
            mkdir("{$this->dir}/{$v}/X86", 0777, true);
        }
        // เวอร์ชันใหม่สุดไม่มี exe (อัปเดตค้าง) ต้องข้าม
        touch("{$this->dir}/4.18.23070.1004-0/MpCmdRun.exe");
        touch("{$this->dir}/4.18.23080.2006-0/MpCmdRun.exe");
        config(Emcc::class)->defenderBinary = '/no/such/MpCmdRun.exe';
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
        parent::tearDown();
    }

    public function testPicksNewestPlatformVersionWhenConfiguredPathMissing(): void
    {
        $this->assertSame(
            $this->dir . DIRECTORY_SEPARATOR . '4.18.23080.2006-0' . DIRECTORY_SEPARATOR . 'MpCmdRun.exe',
            DefenderScanner::binary($this->dir),
        );
    }

    public function testConfiguredPathWinsWhenItExists(): void
    {
        $exe = "{$this->dir}/4.18.23070.1004-0/MpCmdRun.exe";
        config(Emcc::class)->defenderBinary = $exe;
        $this->assertSame($exe, DefenderScanner::binary($this->dir));
    }
}
