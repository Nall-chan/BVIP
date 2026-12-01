<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPLineBase.php';

/*
 * @addtogroup bvip
 * @{
 *
 * @package       BVIP
 * @file          module.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.11
 *
 */

/**
 * RCPPlusCameraEvents: Videoverlust, Bewegung und Sabotage eines Videokanals.
 * Für Videokanal 1 zusätzlich die Zustände der Kamera: Nachtmodus, Weißlicht, Privatsphäre-Modus, PIR und Audio-Alarm
 * (RCP Plus Reference, Firmware 29.80). Variablen entstehen nur, wenn das Gerät die Funktion unterstützt.
 */
class RCPPlusCameraEvents extends BVIPLineBase
{
    /** Statusvariablen */
    private const VariableVideoLoss = 'VIDEOLOSS';
    private const VariableMotion = 'MOTION_SUMMARY';
    private const VariableManipulation = 'MANIPULATION';
    private const VariableNightMode = 'NIGHT_MODE';
    private const VariableIlluminator = 'ILLUMINATOR';
    private const VariablePrivacy = 'PRIVACY_MODE';
    private const VariablePIR = 'PIR';
    private const VariableAudioAlarm = 'AUDIO_ALARM';
    /** Alarme: Ident => Name (wird übersetzt) */
    private const AlarmNames = [
        self::VariableVideoLoss    => 'Video loss',
        self::VariableMotion       => 'Motion',
        self::VariableManipulation => 'Tampering',
        self::VariablePIR          => 'Motion sensor (PIR)',
        self::VariableAudioAlarm   => 'Audio alarm'
    ];
    /** Zustände der Kamera gelten für das ganze Gerät, sie gehören zur Instanz von Videokanal 1 */
    private const DeviceLine = 1;

    protected static $RCPTags = [
        RCPTag::TAG_VIDEO_ALARM_STATE,
        RCPTag::TAG_MOTION_ALARM_STATE,
        RCPTag::TAG_MANIPULATION_ALARM_STATE,
        RCPTag::TAG_NIGHT_MODE_STATE,
        RCPTag::TAG_ILLUMINATOR_STATE,
        RCPTag::TAG_PRIVACY_MODE,
        RCPTag::TAG_PIR_ALARM_STATE,
        RCPTag::TAG_AUPROC_ALARM
    ];

    /**
     * Liest Videoverlust, Bewegung und die optionalen Zustände vom Gerät (Instanz-Funktion BVIP_RequestState).
     * Optionale Zustände, die das Gerät nicht kennt, stehen nur im Debug.
     */
    public function RequestState(): bool
    {
        $Line = $this->ReadPropertyInteger(BVIPProperty::Line);
        foreach ([RCPTag::TAG_VIDEO_ALARM_STATE => 'Read video loss', RCPTag::TAG_MOTION_ALARM_STATE => 'Read motion'] as $Tag => $Context) {
            $Reply = $this->Read($Tag, RCPDataType::RCP_F_FLAG, $Line);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->EchoRCPError($Context, $Reply);
                return false; // keine Folgeanfrage, damit keine Doppelmeldung entsteht
            }
            $this->DecodeRCPEvent($Reply);
        }
        $this->ReadOptional(RCPTag::TAG_MANIPULATION_ALARM_STATE, RCPDataType::RCP_F_FLAG, $Line);
        if ($Line == self::DeviceLine) {
            $this->ReadOptional(RCPTag::TAG_NIGHT_MODE_STATE, RCPDataType::RCP_F_FLAG, 0);
            $this->ReadOptional(RCPTag::TAG_ILLUMINATOR_STATE, RCPDataType::RCP_T_DWORD, 1);
            $this->ReadOptional(RCPTag::TAG_PRIVACY_MODE, RCPDataType::RCP_T_DWORD, 0);
            $this->ReadOptional(RCPTag::TAG_PIR_ALARM_STATE, RCPDataType::RCP_F_FLAG, 1);
            $this->ReadOptional(RCPTag::TAG_AUPROC_ALARM, RCPDataType::RCP_P_OCTET, 1);
        }
        return true;
    }

    /**
     * Schaltet das Weißlicht der Kamera (Instanz-Funktion BVIP_SetIlluminator). Nach Doku, ungetestet.
     */
    public function SetIlluminator(bool $Value): bool
    {
        return $this->WriteState(RCPTag::TAG_ILLUMINATOR_STATE, RCPDataType::RCP_T_DWORD, 1, $Value ? 1 : 0, 'Switch illuminator');
    }

    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        if ($Ident != self::VariableIlluminator) {
            return false;
        }
        $this->SetIlluminator((bool) $Value);
        return true;
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
        $Line = $this->ReadPropertyInteger(BVIPProperty::Line);
        switch ($RCPData->Tag) {
            case RCPTag::TAG_VIDEO_ALARM_STATE:
            case RCPTag::TAG_MOTION_ALARM_STATE:
            case RCPTag::TAG_MANIPULATION_ALARM_STATE:
                if ($RCPData->Num != $Line) {
                    return;
                }
                $Idents = [
                    RCPTag::TAG_VIDEO_ALARM_STATE        => self::VariableVideoLoss,
                    RCPTag::TAG_MOTION_ALARM_STATE       => self::VariableMotion,
                    RCPTag::TAG_MANIPULATION_ALARM_STATE => self::VariableManipulation
                ];
                $this->SetAlarm($Idents[$RCPData->Tag], (bool) $RCPData->Payload);
                return;
        }
        // Zustände der Kamera (Nummer des Sensors bzw. ohne Nummer) nur in der Instanz von Videokanal 1
        if ($Line != self::DeviceLine) {
            return;
        }
        switch ($RCPData->Tag) {
            case RCPTag::TAG_NIGHT_MODE_STATE:
                // Nur Anzeige: Schreiben lehnt z. B. die FLEXIDOME IP 4000i mit „write error“ ab (live geprüft)
                $this->RegisterVariableBoolean(self::VariableNightMode, $this->Translate('Night mode'), BVIPPresentation::State($this->Translate('Off'), $this->Translate('On')));
                $this->MaintainAction(self::VariableNightMode, false);
                $this->SetValueBoolean(self::VariableNightMode, (bool) $RCPData->Payload);
                break;
            case RCPTag::TAG_ILLUMINATOR_STATE:
                $this->SetSwitch(self::VariableIlluminator, 'White light', ((int) $RCPData->Payload) != 0);
                break;
            case RCPTag::TAG_PRIVACY_MODE:
                // T_DWORD: Byte 0 Status (0 aus, 1 an), Byte 1 Quelle, Byte 2–3 Timeout
                $this->RegisterVariableBoolean(self::VariablePrivacy, $this->Translate('Privacy mode'), BVIPPresentation::State($this->Translate('Off'), $this->Translate('On')));
                $this->SetValueBoolean(self::VariablePrivacy, ((((int) $RCPData->Payload) >> 24) & 0xff) == 1);
                break;
            case RCPTag::TAG_PIR_ALARM_STATE:
                $this->SetAlarm(self::VariablePIR, (bool) $RCPData->Payload);
                break;
            case RCPTag::TAG_AUPROC_ALARM:
                // 4 Byte Alarm-Flags je Frequenzband: Alarm, sobald eines gesetzt ist
                $this->SetAlarm(self::VariableAudioAlarm, trim((string) $RCPData->Payload, "\0") !== '');
                break;
        }
    }

    private function SetAlarm(string $Ident, bool $Value): void
    {
        $this->RegisterVariableBoolean($Ident, $this->Translate(self::AlarmNames[$Ident]), BVIPPresentation::Alert($this->Translate('OK'), $this->Translate('Alarm')));
        $this->SetValueBoolean($Ident, $Value);
    }

    private function SetSwitch(string $Ident, string $Name, bool $Value): void
    {
        $this->RegisterVariableBoolean($Ident, $this->Translate($Name), BVIPPresentation::SwitchOnOff());
        $this->EnableAction($Ident);
        $this->SetValueBoolean($Ident, $Value);
    }

    private function Read(int $Tag, int $DataType, int $Num): RCPData
    {
        $RCPData = new RCPData();
        $RCPData->Tag = $Tag;
        $RCPData->DataType = $DataType;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $Num;
        return $this->Send($RCPData);
    }

    /**
     * Optionale Abfrage: auswerten, Fehler nur im Debug.
     */
    private function ReadOptional(int $Tag, int $DataType, int $Num): void
    {
        $Reply = $this->Read($Tag, $DataType, $Num);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->SendDebug(RCPTag::ToString($Tag), RCPError::ToString($Reply->Error), 0);
            return;
        }
        $this->DecodeRCPEvent($Reply);
    }

    private function WriteState(int $Tag, int $DataType, int $Num, mixed $Value, string $Context): bool
    {
        if ($this->ReadPropertyInteger(BVIPProperty::Line) != self::DeviceLine) {
            echo $this->Translate('Only available in the instance of video line 1.') . PHP_EOL;
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = $Tag;
        $RCPData->DataType = $DataType;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $Num;
        $RCPData->Payload = $Value;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError($Context, $Reply);
            return false;
        }
        $Reply = $this->Read($Tag, $DataType, $Num);
        if ($Reply->Error == RCPError::RCP_ERROR_NO_ERROR) {
            $this->DecodeRCPEvent($Reply);
        }
        return true;
    }
}

/* @} */
