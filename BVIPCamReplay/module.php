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
 * @version       3.10
 *
 */

/**
 * RCPPlusCameraRecording: Aufzeichnung eines Videokanals: Zustand der Aufnahme (Meldung), Aufnahme ein/aus und
 * Wiedergabe als RTSP-Medienobjekt mit Steuerung der Geschwindigkeit (RCP Plus Reference, Firmware 29.80;
 * Zustand live geprüft an Kameras mit Aufzeichnung über einen VRM).
 */
class RCPPlusCameraRecording extends BVIPLineBase
{
    use \BVIP\VariableProfileHelper;

    /** Variablenprofil bis Version 3.0, ersetzt durch eine Darstellung */
    private const LegacyProfile = 'BVIP.ReplayControl';
    /** Mindest-Firmware für die Wiedergabe per RTSP */
    private const MinFirmware = 5.7;
    /** Eigenschaften */
    private const PropertyRecording = 'Recording';
    private const PropertyAutoplay = 'Autoplay';
    /** Statusvariable und Medienobjekt */
    private const VariableControl = 'CONTROL';
    private const VariableState = 'REC_STATE';
    private const VariableTrigger = 'REC_TRIGGER';
    private const VariableRecording = 'RECORDING';
    /** Zustand der Aufnahme (CONF_HD_MGR_REC_STATUS, Byte 0) => Beschriftung (wird übersetzt) */
    private const RecordingStates = [
        0 => 'Off', 1 => 'No recording', 2 => 'Standby', 3 => 'Pre-alarm recording', 4 => 'Alarm recording', 5 => 'Post-alarm recording'
    ];
    /** Auslöser (CONF_HD_MGR_REC_STATUS, Byte 3) => Beschriftung (wird übersetzt) */
    private const RecordingTriggers = [0x02 => 'Input', 0x04 => 'Motion', 0x08 => 'Video loss', 0x10 => 'Virtual alarm'];
    private const MediaStream = 'STREAM';
    /** Geschwindigkeiten der Wiedergabe => Beschriftung */
    private const ControlOptions = [
        -16 => '16x', -8 => '8x', -4 => '4x', -2 => '<<', -1 => '<',
        0   => 'II',
        1   => '>', 2 => '>>', 4 => '4x', 8 => '8x', 16 => '16x'
    ];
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
        $this->RegisterPropertyBoolean(self::PropertyAutoplay, true);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->RegisterVariableInteger(self::VariableControl, $this->Translate('Control'), BVIPPresentation::Enumeration(self::ControlOptions));
        $this->EnableAction(self::VariableControl);
        // Die eigene Variable nutzt jetzt die Darstellung; altes Profil löschen, wenn es niemand mehr nutzt
        $this->UnregisterProfile(self::LegacyProfile);
        $this->SetValueInteger(self::VariableControl, $this->ReadPropertyBoolean(self::PropertyAutoplay) ? 1 : 0);
        parent::ApplyChanges();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(parent::GetConfigurationForm(), true);
        $Firmware = $this->GetFirmware();
        if (($Firmware > 0) && ($Firmware < self::MinFirmware)) {
            array_unshift($Form['elements'], ['type' => 'Label', 'caption' => 'Firmware is not supported.']);
            // Die Auswahl des Videokanals ist jetzt das zweite Element, die Optionen wurden schon gesetzt.
        }
        return json_encode($Form);
    }

    /**
     * Setzt die Adresse des Medienobjekts für die aktuelle Geschwindigkeit (Instanz-Funktion BVIP_RequestState).
     * Die Zugangsdaten stammen aus dem Splitter und stehen nur im Medienobjekt.
     */
    public function RequestState(): bool
    {
        $Firmware = $this->GetFirmware();
        if (($Firmware > 0) && ($Firmware < self::MinFirmware)) {
            echo $this->Translate('Firmware is not supported.') . PHP_EOL;
            return false;
        }
        $Host = '';
        $User = '';
        $Pass = '';
        if ($this->ParentID > 0) {
            $IOId = @IPS_GetInstance($this->ParentID)['ConnectionID'];
            $User = (string) IPS_GetProperty($this->ParentID, BVIPProperty::User);
            $Pass = (string) IPS_GetProperty($this->ParentID, BVIPProperty::Password);
            if ($IOId > 0) {
                $Host = (string) IPS_GetProperty($IOId, 'Host');
            }
        }
        if ($Host == '') {
            echo $this->Translate('Instance has no active parent.') . PHP_EOL;
            return false;
        }
        $Auth = ($Pass != '') ? rawurlencode($User) . ':' . rawurlencode($Pass) . '@' : '';
        $Url = 'rtsp://' . $Auth . $Host . '?rec=1&rnd=' . $this->InstanceID
            . '&line=' . $this->ReadPropertyInteger(BVIPProperty::Line)
            . '&inst=' . $this->ReadPropertyInteger(self::PropertyRecording)
            . '&seek=0xFFFFFFFF&speed=' . $this->GetValue(self::VariableControl);
        $MediaID = $this->FindIDForIdent(self::MediaStream);
        if ($MediaID == 0) {
            $MediaID = IPS_CreateMedia(MEDIATYPE_STREAM);
            IPS_SetParent($MediaID, $this->InstanceID);
            IPS_SetName($MediaID, $this->Translate('Replay'));
            IPS_SetIdent($MediaID, self::MediaStream);
        }
        IPS_SetMediaFile($MediaID, $Url, false);
        $this->ReadRecordingState();
        // Zugangsdaten nie im Klartext im Debug ausgeben
        $this->SendDebug('URL', ($Auth === '') ? $Url : str_replace($Auth, '***:***@', $Url), 0);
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
     * Bedienung der Steuervariable.
     */
    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        if ($Ident == self::VariableRecording) {
            $this->SetRecording((bool) $Value);
            return true;
        }
        if ($Ident != self::VariableControl) {
            return false;
        }
        if (!array_key_exists((int) $Value, self::ControlOptions)) {
            echo $this->Translate('Invalid value.') . PHP_EOL;
            return true;
        }
        $this->SetValueInteger(self::VariableControl, (int) $Value);
        $this->RequestState();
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
