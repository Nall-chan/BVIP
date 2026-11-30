<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../libs/BVIPVCA.php';

/**
 * Prüft die VCA-Payloads gegen Mitschnitte einer FLEXIDOME IP 4000i (live 2026-11-30) und die RCP Plus Reference FW 29.80.
 */
class VCATest extends TestCase
{
    public function testParseTaskNames(): void
    {
        // CONF_VIPROC_RE_TASK_NAMES: IVA, 3 Tasks („Auto da“ Typ 9, „Auto weg“ Typ 8, „Bewegung“ Typ 1)
        $Payload = hex2bin('00010003')
            . "\x01\x09" . str_pad('Auto da', 64, "\0")
            . "\x02\x08" . str_pad('Auto weg', 64, "\0")
            . "\x03\x01" . str_pad('Bewegung', 64, "\0");
        $this->assertSame([
            1 => ['Type' => 9, 'Name' => 'Auto da'],
            2 => ['Type' => 8, 'Name' => 'Auto weg'],
            3 => ['Type' => 1, 'Name' => 'Bewegung']
        ], BVIPVCA::ParseTaskNames($Payload));
    }

    public function testParseTaskNamesUtf8WithoutNull(): void
    {
        $Name = str_repeat('ä', 32); // 64 Byte UTF-8, ohne Null
        $this->assertSame([5 => ['Type' => 2, 'Name' => $Name]], BVIPVCA::ParseTaskNames(hex2bin('00010001') . "\x05\x02" . $Name));
    }

    public function testParseAlarm(): void
    {
        // Mitschnitt: keine Flags, keine Task aktiv, Profil 1
        $this->assertSame(['Flags' => 0, 'Tasks' => 0, 'ConfigId' => 1], BVIPVCA::ParseAlarm(hex2bin('0000000001')));
        // Flamme (0x0040), Task 1 und 3, Profil 2
        $this->assertSame(['Flags' => 0x0040, 'Tasks' => 0x0005, 'ConfigId' => 2], BVIPVCA::ParseAlarm(hex2bin('0040000502')));
        // Ältere Geräte senden nur die Flags
        $this->assertSame(['Flags' => 0x8000, 'Tasks' => null, 'ConfigId' => null], BVIPVCA::ParseAlarm(hex2bin('8000')));
    }

    public function testParseCounters(): void
    {
        $Name = mb_convert_encoding('Einfahrt', 'UTF-16BE', 'UTF-8');
        $Payload = "\x02"
            . "\x01\x00" . str_pad($Name, 64, "\0") . pack('N', 42)
            . "\x07\x00" . str_pad('', 64, "\0") . pack('N', 4026531840);
        $this->assertSame([
            1 => ['Name' => 'Einfahrt', 'Value' => 42],
            7 => ['Name' => '', 'Value' => 4026531840]
        ], BVIPVCA::ParseCounters($Payload));
    }

    public function testParseShortPayloads(): void
    {
        $this->assertSame([], BVIPVCA::ParseTaskNames(''));
        $this->assertSame([], BVIPVCA::ParseCounters(''));
        $this->assertSame([], BVIPVCA::ParseCounters("\x01\x01"));
    }
}
