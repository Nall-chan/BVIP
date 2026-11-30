<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../libs/BVIPPTZ.php';

/**
 * Prüft die BICOM-PTZ-Payloads gegen die Beispiele aus dem Bosch „Standard Integration Package“ (FW 5.70, Kap. 3.1).
 */
class PTZTest extends TestCase
{
    public static function MoveVectors(): array
    {
        // Pan, Tilt, Zoom => Payload aus der Doku
        return [
            'stop'              => [0, 0, 0, '800006011085000000'],
            'pan left min'      => [-1, 0, 0, '800006011085010000'],
            'pan left max'      => [-15, 0, 0, '8000060110850F0000'],
            'pan right min'     => [1, 0, 0, '800006011085810000'],
            'pan right max'     => [15, 0, 0, '8000060110858F0000'],
            'tilt up min'       => [0, 1, 0, '800006011085008100'],
            'tilt up max'       => [0, 15, 0, '800006011085008F00'],
            'tilt down min'     => [0, -1, 0, '800006011085000100'],
            'tilt down max'     => [0, -15, 0, '800006011085000F00'],
            'zoom in min'       => [0, 0, 1, '800006011085000081'],
            'zoom in max'       => [0, 0, 7, '800006011085000087'],
            'zoom out min'      => [0, 0, -1, '800006011085000001'],
            'zoom out max'      => [0, 0, -7, '800006011085000007'],
            'speed is limited'  => [99, -99, 99, '8000060110858F0F87'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('MoveVectors')]
    public function testMove(int $Pan, int $Tilt, int $Zoom, string $Expected): void
    {
        $this->assertSame(strtolower($Expected), bin2hex(BVIPPTZ::Move($Pan, $Tilt, $Zoom)));
    }

    public function testStop(): void
    {
        $this->assertSame('800006011085000000', bin2hex(BVIPPTZ::Stop()));
    }

    public function testPresets(): void
    {
        $this->assertSame('80000201b080070501', bin2hex(BVIPPTZ::GotoPreset(1)));
        $this->assertSame('80000201b080070563', bin2hex(BVIPPTZ::GotoPreset(99)));
        $this->assertSame('80000201b080070401', bin2hex(BVIPPTZ::SetPreset(1)));
        $this->assertSame('80000201b080070463', bin2hex(BVIPPTZ::SetPreset(99)));
    }

    public function testGetPosition(): void
    {
        $this->assertSame('810006011201', bin2hex(BVIPPTZ::GetPosition(BVIPPTZ::ObjectPanPosition)));
        $this->assertSame('810006011301', bin2hex(BVIPPTZ::GetPosition(BVIPPTZ::ObjectTiltPosition)));
        $this->assertSame('810006011401', bin2hex(BVIPPTZ::GetPosition(BVIPPTZ::ObjectZoomPosition)));
    }

    public function testPresetRange(): void
    {
        $this->assertFalse(BVIPPTZ::IsValidPreset(0));
        $this->assertTrue(BVIPPTZ::IsValidPreset(1));
        $this->assertTrue(BVIPPTZ::IsValidPreset(99));
        $this->assertFalse(BVIPPTZ::IsValidPreset(100));
    }
}
