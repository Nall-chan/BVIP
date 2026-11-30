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
 * RCPPlusCameraReplay: Wiedergabe einer Aufzeichnung als RTSP-Medienobjekt mit Steuerung der Geschwindigkeit.
 */
class RCPPlusCameraReplay extends BVIPLineBase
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
    private const MediaStream = 'STREAM';
    /** Geschwindigkeiten der Wiedergabe => Beschriftung */
    private const ControlOptions = [
        -16 => '16x', -8 => '8x', -4 => '4x', -2 => '<<', -1 => '<',
        0   => 'II',
        1   => '>', 2 => '>>', 4 => '4x', 8 => '8x', 16 => '16x'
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
        // Zugangsdaten nie im Klartext im Debug ausgeben
        $this->SendDebug('URL', ($Auth === '') ? $Url : str_replace($Auth, '***:***@', $Url), 0);
        return true;
    }

    /**
     * Bedienung der Steuervariable.
     */
    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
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
    }
}

/* @} */
