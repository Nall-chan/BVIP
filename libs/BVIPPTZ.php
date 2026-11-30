<?php

declare(strict_types=1);

/**
 * @addtogroup bvip
 * @{
 *
 * @file          BVIPPTZ.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.10
 */

/**
 * Erzeugt BICOM-Payloads für PTZ-Befehle, die per RCP+ CONF_BICOM_COMMAND (0x09a5, Num = Videokanal)
 * an die Kamera gesendet werden.
 * Quelle: Bosch „Standard Integration Package“ (FW 5.70, Kap. 3.1 PTZ, BICOM-Beispiele) und
 * „RCP+ Commands for Advanced Integration Package“ (Kap. 2.12). Die vollständige BICOM-Dokumentation liegt nicht vor.
 * Ohne PTZ-Testgerät, nur gegen die Beispiel-Payloads der Doku geprüft (Unit-Test).
 */
class BVIPPTZ
{
    /** Flags: Bit 7 muss immer gesetzt sein */
    public const FlagsAvailable = 0x80;
    /** Flags: Antwort mit Payload erwartet (Beispiele für GET) */
    public const FlagReturnPayload = 0x01;

    /** BICOM-Server „Device Server“ (Presets) */
    public const ServerDevice = 0x0002;
    /** BICOM-Server „PTZ Server“ */
    public const ServerPTZ = 0x0006;

    /** Objekt: kontinuierliche Bewegung (Operation MoveContVarSpeed) */
    public const ObjectMove = 0x0110;
    /** Objekt: Pan-Position (Radiant × 10000) */
    public const ObjectPanPosition = 0x0112;
    /** Objekt: Tilt-Position (Radiant × 10000) */
    public const ObjectTiltPosition = 0x0113;
    /** Objekt: Zoom-Position (0 = weit, 255 = maximaler optischer Zoom) */
    public const ObjectZoomPosition = 0x0114;
    /** Objekt: Preset-Befehle (Prepositionen) */
    public const ObjectPreset = 0x01B0;

    public const OperationGet = 0x01;
    public const OperationSetGet = 0x03;
    public const OperationMoveContVarSpeed = 0x85;
    public const OperationPreset = 0x80;

    /** Preset-Befehl: Preset anfahren („get preposition“) */
    public const PresetGoto = 0x05;
    /** Preset-Befehl: aktuelle Position als Preset speichern („set preposition“) */
    public const PresetSet = 0x04;

    /** Höchste Geschwindigkeit für Pan und Tilt */
    public const MaxSpeedPanTilt = 15;
    /** Höchste Geschwindigkeit für Zoom */
    public const MaxSpeedZoom = 7;
    /** Gültige Preset-Nummern laut Doku (Beispiele 1 und 99) */
    public const MinPreset = 1;
    public const MaxPreset = 99;

    /**
     * Kontinuierliche Bewegung mit Geschwindigkeit. 0 stoppt die jeweilige Achse.
     *
     * @param int $Pan  -15 (links) bis 15 (rechts)
     * @param int $Tilt -15 (runter) bis 15 (hoch)
     * @param int $Zoom -7 (weit) bis 7 (nah)
     *
     * @return string Payload für CONF_BICOM_COMMAND
     */
    public static function Move(int $Pan, int $Tilt, int $Zoom): string
    {
        return self::Header(self::FlagsAvailable, self::ServerPTZ, self::ObjectMove, self::OperationMoveContVarSpeed)
            . chr(self::SpeedByte($Pan, self::MaxSpeedPanTilt))
            . chr(self::SpeedByte($Tilt, self::MaxSpeedPanTilt))
            . chr(self::SpeedByte($Zoom, self::MaxSpeedZoom));
    }

    /**
     * Stoppt alle Bewegungen.
     */
    public static function Stop(): string
    {
        return self::Move(0, 0, 0);
    }

    /**
     * Preset anfahren.
     */
    public static function GotoPreset(int $Preset): string
    {
        return self::PresetCommand(self::PresetGoto, $Preset);
    }

    /**
     * Aktuelle Position als Preset speichern.
     */
    public static function SetPreset(int $Preset): string
    {
        return self::PresetCommand(self::PresetSet, $Preset);
    }

    /**
     * Position einer Achse lesen (Antwort: 2 Byte am Ende der Payload).
     *
     * @param int $Object ObjectPanPosition, ObjectTiltPosition oder ObjectZoomPosition
     */
    public static function GetPosition(int $Object): string
    {
        return self::Header(self::FlagsAvailable | self::FlagReturnPayload, self::ServerPTZ, $Object, self::OperationGet);
    }

    /**
     * Prüft eine Preset-Nummer.
     */
    public static function IsValidPreset(int $Preset): bool
    {
        return ($Preset >= self::MinPreset) && ($Preset <= self::MaxPreset);
    }

    /**
     * Richtung (Bit 7) und Geschwindigkeit (untere Bits) einer Achse.
     * Positive Werte: rechts / hoch / nah, negative: links / runter / weit.
     */
    public static function SpeedByte(int $Value, int $Max): int
    {
        $Speed = min(abs($Value), $Max);
        if ($Speed == 0) {
            return 0;
        }
        return (($Value > 0) ? 0x80 : 0x00) | $Speed;
    }

    private static function PresetCommand(int $Command, int $Preset): string
    {
        // 0x07: Kennung des Preset-Befehls laut den Beispielen der Doku
        return self::Header(self::FlagsAvailable, self::ServerDevice, self::ObjectPreset, self::OperationPreset)
            . chr(0x07) . chr($Command) . chr($Preset);
    }

    private static function Header(int $Flags, int $Server, int $Object, int $Operation): string
    {
        return chr($Flags) . pack('n', $Server) . pack('n', $Object) . chr($Operation);
    }
}

/* @} */
