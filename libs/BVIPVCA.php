<?php

declare(strict_types=1);

/**
 * @addtogroup bvip
 * @{
 *
 * @file          BVIPVCA.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       3.11
 */

/**
 * Payloads der Videoanalyse (VCA) nach RCP Plus Reference, Firmware 29.80. Ohne Symcon-Abhängigkeit.
 */
class BVIPVCA
{
    /** VIPROC_MODE: stilles VCA (Metadaten ohne Alarme) */
    public const ModeSilent = 0;
    /** VIPROC_MODE: VCA aus */
    public const ModeOff = 0xfd;
    /** VIPROC_MODE: Profil nach Zeitplan */
    public const ModeScheduler = 0xfe;
    /** VIPROC_MODE: Profil per Skript bzw. Alarm-Task */
    public const ModeScript = 0xff;
    /** VIPROC_MODE: höchste Profilnummer laut Doku */
    public const MaxProfiles = 32;

    /** Länge eines Tasks in VIPROC_RE_TASK_NAMES: Id, Typ, Name (64 Byte UTF-8) */
    private const TaskLength = 66;
    /** Länge eines Zählers in IVA_COUNTER_VALUES: Id, Typ, Name (64 Byte UTF-16), Wert (4 Byte) */
    private const CounterLength = 70;

    /**
     * CONF_VIPROC_ALARM: Alarm-Flags (2 Byte), Zustand der Tasks (2 Byte, Bit 0 = Task-Id 1), Profil (1 Byte).
     *
     * @return array{Flags: int, Tasks: int|null, ConfigId: int|null} null, wenn das Gerät den Teil nicht sendet.
     */
    public static function ParseAlarm(string $Payload): array
    {
        return [
            'Flags'    => (strlen($Payload) >= 2) ? unpack('n', $Payload)[1] : 0,
            'Tasks'    => (strlen($Payload) >= 4) ? unpack('n', substr($Payload, 2, 2))[1] : null,
            'ConfigId' => (strlen($Payload) >= 5) ? ord($Payload[4]) : null
        ];
    }

    /**
     * CONF_VIPROC_RE_TASK_NAMES: Algorithmus (2 Byte), Anzahl (2 Byte), je Task Id, Typ und Name.
     *
     * @return array Task-Id => ['Type' => int, 'Name' => string]
     */
    public static function ParseTaskNames(string $Payload): array
    {
        $Tasks = [];
        if (strlen($Payload) < 4) {
            return $Tasks;
        }
        $Count = unpack('n', substr($Payload, 2, 2))[1];
        for ($Index = 0; $Index < $Count; $Index++) {
            $Task = substr($Payload, 4 + ($Index * self::TaskLength), self::TaskLength);
            if (strlen($Task) < 2) {
                break;
            }
            $Tasks[ord($Task[0])] = ['Type' => ord($Task[1]), 'Name' => self::CutAtNull(substr($Task, 2))];
        }
        return $Tasks;
    }

    /**
     * CONF_IVA_COUNTER_VALUES: Anzahl (1 Byte), je Zähler Id, Typ, Name (UTF-16) und Wert.
     *
     * @return array Zähler-Id => ['Name' => string, 'Value' => int]
     */
    public static function ParseCounters(string $Payload): array
    {
        $Counters = [];
        if (strlen($Payload) < 1) {
            return $Counters;
        }
        $Count = ord($Payload[0]);
        for ($Index = 0; $Index < $Count; $Index++) {
            $Counter = substr($Payload, 1 + ($Index * self::CounterLength), self::CounterLength);
            if (strlen($Counter) < self::CounterLength) {
                break;
            }
            $Counters[ord($Counter[0])] = [
                'Name'  => self::CutAtNull(mb_convert_encoding(substr($Counter, 2, 64), 'UTF-8', 'UTF-16BE')),
                'Value' => unpack('N', substr($Counter, 66, 4))[1]
            ];
        }
        return $Counters;
    }

    private static function CutAtNull(string $Value): string
    {
        $End = strpos($Value, chr(0));
        return trim(($End === false) ? $Value : substr($Value, 0, $End));
    }
}

/* @} */
