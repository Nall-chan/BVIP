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
 * RCPPlusCameraRecording: Aufzeichnung eines Videokanals: Zustand der Aufnahme mit Auslöser (Meldung) und Aufnahme ein/aus
 * (RCP Plus Reference, Firmware 29.80; Zustand live geprüft an Kameras mit Aufzeichnung über einen VRM).
 * Die frühere Wiedergabe als RTSP-Medienobjekt entfällt: Symcon übernimmt eine geänderte Adresse (Geschwindigkeit) nicht,
 * ohne Sprung zu Datum/Uhrzeit und ohne Zeitstrahl hatte sie keinen Mehrwert (Entscheidung Nutzer 2026-12-01).
 */
class RCPPlusCameraRecording extends BVIPLineBase
{
    use \BVIP\VariableProfileHelper;

    /** Variablenprofil bis Version 3.0 (Wiedergabe-Steuerung), wird gelöscht, sobald keine Variable es mehr nutzt */
    private const LegacyProfile = 'BVIP.ReplayControl';
    /** Eigenschaften */
    private const PropertyRecording = 'Recording';
    /** Statusvariablen */
    private const VariableState = 'REC_STATE';
    private const VariableTrigger = 'REC_TRIGGER';
    private const VariableRecording = 'RECORDING';
    /** Steuervariable der früheren Wiedergabe; vorhandene Variablen bleiben, sind aber nicht mehr bedienbar */
    private const VariableLegacyControl = 'CONTROL';
    /** Zustand der Aufnahme (CONF_HD_MGR_REC_STATUS, Byte 0) => Beschriftung (wird übersetzt) */
    private const RecordingStates = [
        0 => 'Off', 1 => 'No recording', 2 => 'Standby', 3 => 'Pre-alarm recording', 4 => 'Alarm recording', 5 => 'Post-alarm recording'
    ];
    /** Auslöser (CONF_HD_MGR_REC_STATUS, Byte 3) => Beschriftung (wird übersetzt) */
    private const RecordingTriggers = [0x02 => 'Input', 0x04 => 'Motion', 0x08 => 'Video loss', 0x10 => 'Virtual alarm'];
    protected static $RCPTags = [
        RCPTag::TAG_HD_MGR_REC_STATUS,
        RCPTag::TAG_HD_MGR_REC_STATUS_SECONDARY,
        RCPTag::TAG_HD_MGR_START,
        RCPTag::TAG_HD_MGR_START_SECONDARY
    ];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(self::PropertyRecording, 1);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        // Vorhandene Steuervariable der früheren Wiedergabe nicht löschen (Objekt des Nutzers), aber die Bedienung abschalten
        if ($this->FindIDForIdent(self::VariableLegacyControl) > 0) {
            $this->DisableAction(self::VariableLegacyControl);
        }
        $this->UnregisterProfile(self::LegacyProfile);
        parent::ApplyChanges();
    }

    /**
     * Liest Zustand und Schalter der Aufnahme (Instanz-Funktion BVIP_RequestState).
     */
    public function RequestState(): bool
    {
        if (!$this->CheckLine()) {
            return false;
        }
        $this->ReadRecordingState();
        return true;
    }

    /**
     * Schaltet die Aufnahme der gewählten Aufzeichnung ein oder aus (Instanz-Funktion BVIP_SetRecording).
     * Bei Aufzeichnung über einen VRM steuert dieser die Aufnahme ebenfalls.
     */
    public function SetRecording(bool $Value): bool
    {
        if (!$this->CheckLine()) {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = $this->GetTag(RCPTag::TAG_HD_MGR_START, RCPTag::TAG_HD_MGR_START_SECONDARY);
        $RCPData->DataType = RCPDataType::RCP_F_FLAG;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        $RCPData->Payload = $Value;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Switch recording', $Reply);
            return false;
        }
        $this->ReadRecordingState();
        return true;
    }

    /**
     * Bedienung der Statusvariable Aufzeichnung.
     */
    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        if ($Ident != self::VariableRecording) {
            return false;
        }
        $this->SetRecording((bool) $Value);
        return true;
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
        if ($RCPData->Num != $this->ReadPropertyInteger(BVIPProperty::Line)) {
            return;
        }
        switch ($RCPData->Tag) {
            case $this->GetTag(RCPTag::TAG_HD_MGR_REC_STATUS, RCPTag::TAG_HD_MGR_REC_STATUS_SECONDARY):
                // Byte 0 Zustand, Byte 1 Aufnahme-Preset, Byte 2 Encoder-Preset, Byte 3 Auslöser
                $Payload = (string) $RCPData->Payload;
                if (strlen($Payload) < 1) {
                    return;
                }
                $States = [];
                foreach (self::RecordingStates as $Value => $Caption) {
                    $States[$Value] = $this->Translate($Caption);
                }
                $this->RegisterVariableInteger(self::VariableState, $this->Translate('Recording state'), BVIPPresentation::Enumeration($States));
                $this->SetValueInteger(self::VariableState, ord($Payload[0]));
                if (strlen($Payload) >= 4) {
                    $Triggers = [];
                    foreach (self::RecordingTriggers as $Mask => $Caption) {
                        if ((ord($Payload[3]) & $Mask) != 0) {
                            $Triggers[] = $this->Translate($Caption);
                        }
                    }
                    $this->RegisterVariableString(self::VariableTrigger, $this->Translate('Recording trigger'), BVIPPresentation::Text());
                    $this->SetValueString(self::VariableTrigger, (count($Triggers) > 0) ? implode(', ', $Triggers) : '-');
                }
                break;
            case $this->GetTag(RCPTag::TAG_HD_MGR_START, RCPTag::TAG_HD_MGR_START_SECONDARY):
                $this->RegisterVariableBoolean(self::VariableRecording, $this->Translate('Recording'), BVIPPresentation::SwitchOnOff());
                $this->EnableAction(self::VariableRecording);
                $this->SetValueBoolean(self::VariableRecording, (bool) $RCPData->Payload);
                break;
        }
    }

    /**
     * Liest Zustand und Schalter der Aufnahme. Optional: Fehler nur im Debug.
     */
    private function ReadRecordingState(): void
    {
        foreach ([
            $this->GetTag(RCPTag::TAG_HD_MGR_REC_STATUS, RCPTag::TAG_HD_MGR_REC_STATUS_SECONDARY) => RCPDataType::RCP_P_OCTET,
            $this->GetTag(RCPTag::TAG_HD_MGR_START, RCPTag::TAG_HD_MGR_START_SECONDARY)           => RCPDataType::RCP_F_FLAG
        ] as $Tag => $DataType) {
            $RCPData = new RCPData();
            $RCPData->Tag = $Tag;
            $RCPData->DataType = $DataType;
            $RCPData->RW = RCPReadWrite::RCP_DO_READ;
            $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
            $Reply = $this->Send($RCPData);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->SendDebug(RCPTag::ToString($Tag), RCPError::ToString($Reply->Error), 0);
                continue;
            }
            $this->DecodeRCPEvent($Reply);
        }
    }

    /**
     * Befehl der gewählten Aufzeichnung (1 = primär, 2 = sekundär).
     */
    private function GetTag(int $Primary, int $Secondary): int
    {
        return ($this->ReadPropertyInteger(self::PropertyRecording) == 2) ? $Secondary : $Primary;
    }
}

/* @} */
