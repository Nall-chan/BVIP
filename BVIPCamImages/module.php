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
 * RCPPlusCameraImages: Medienobjekte für den Stream eines Videokanals (RTSP, MJPEG), eigene Kachel und PTZ.
 */
class RCPPlusCameraImages extends BVIPLineBase
{
    /** Ident des Medienobjekts für den MJPEG-Stream (HTTP, klassisches WebFront) */
    private const MediaMJPEG = 'MJPEG';
    /** Ident des Medienobjekts für den RTSP-Stream (H.264, Kachel-Visualisierung) */
    private const MediaRTSP = 'RTSP';
    /** Eigenschaften */
    private const PropertyMJPEG = 'MJPEG';
    private const PropertyJPEGSize = 'JPEGSize';
    private const PropertyJPEGQuality = 'JPEGQuality';
    private const PropertyRTSP = 'RTSP';
    private const PropertyStream = 'Stream';
    private const PropertyTile = 'Tile';
    private const PropertyTilePTZSpeed = 'TilePTZSpeed';
    private const PropertyTileControlSize = 'TileControlSize';
    private const PropertyTileControlOpacity = 'TileControlOpacity';
    private const PropertyTilePresets = 'TilePresets';
    /**
     * Darstellung der Instanz: Standard, eigene HTML-Kachel bzw. HTML-Kachel auch im Vollbild (ab 9.1).
     * Werte von INSTANCE_VISUALIZATION_TYPE_*; die Konstanten fehlen in älteren Versionen und werden nie direkt genutzt.
     */
    private const VisualizationTypeDefault = 0;
    private const VisualizationTypeHTML = 1;
    private const VisualizationTypeHTMLFullscreen = 2;
    /** Gültigkeit des Tokens für den Stream über den Proxy von Symcon in Sekunden (wie im ONVIF-Modul) */
    private const StreamTokenLifetime = 900;
    /** Attribut: PTZ des Videokanals laut Gerät (CONF_PTZ_CONTROLLER_AVAILABLE) */
    private const AttributePTZ = 'PTZ';
    private const PTZUnknown = -1;
    private const PTZNo = 0;
    private const PTZYes = 1;
    /** Modus der seriellen Schnittstelle ohne PTZ (CONF_SERIAL_PORT_APP_VAL) */
    private const SerialModeTerminal = 0;
    private const SerialModeTransparent = 255;
    /** Richtungen der Bedienelemente der Kachel => Achse (0 = Pan, 1 = Tilt, 2 = Zoom) und Vorzeichen */
    private const TileDirections = [
        'left'  => [0, -1],
        'right' => [0, 1],
        'up'    => [1, 1],
        'down'  => [1, -1],
        'near'  => [2, 1],
        'far'   => [2, -1]
    ];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyBoolean(self::PropertyMJPEG, false);
        $this->RegisterPropertyString(self::PropertyJPEGSize, 'XL');
        $this->RegisterPropertyInteger(self::PropertyJPEGQuality, 5);
        $this->RegisterPropertyBoolean(self::PropertyRTSP, true);
        $this->RegisterPropertyInteger(self::PropertyStream, 1);
        // Eigene Kachel mit Stream und PTZ-Steuerung (aus: Standarddarstellung mit den Medienobjekten)
        $this->RegisterPropertyBoolean(self::PropertyTile, false);
        $this->RegisterPropertyInteger(self::PropertyTilePTZSpeed, 8);
        $this->RegisterPropertyInteger(self::PropertyTileControlSize, 150);
        $this->RegisterPropertyInteger(self::PropertyTileControlOpacity, 70);
        $this->RegisterPropertyInteger(self::PropertyTilePresets, 0);
        $this->RegisterAttributeInteger(self::AttributePTZ, self::PTZUnknown);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->SetVisualizationType($this->ReadPropertyBoolean(self::PropertyTile) ? $this->GetTileVisualizationType() : self::VisualizationTypeDefault);
        parent::ApplyChanges();
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        // Abgewählte Medienobjekte löschen: Der Haken in der Konfiguration ist die Entscheidung des Nutzers
        if (!$this->ReadPropertyBoolean(self::PropertyMJPEG)) {
            $this->DeleteMediaStream(self::MediaMJPEG);
        }
        if (!$this->ReadPropertyBoolean(self::PropertyRTSP)) {
            $this->DeleteMediaStream(self::MediaRTSP);
        }
    }

    /**
     * Interne Funktion des SDK.
     * Ergänzt in den Bereichen RTSP und MJPEG eine Vorschau des Medienobjekts im Popup (wie ONVIF Media Stream).
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(parent::GetConfigurationForm(), true);
        $Media = [self::PropertyRTSP => self::MediaRTSP, self::PropertyMJPEG => self::MediaMJPEG];
        // Startzustand wie das onChange in form.json: Die Einstellungen der PTZ-Steuerung nur mit eigener Kachel zeigen
        $Tile = $this->ReadPropertyBoolean(self::PropertyTile);
        // Meldet das Gerät für diesen Kanal kein PTZ, ersetzt ein Hinweis die PTZ-Optionen
        $NoPTZ = ($this->ReadAttributeInteger(self::AttributePTZ) == self::PTZNo);
        foreach ($Form['elements'] as &$Element) {
            if (($Element['type'] == 'ExpansionPanel') && (($Element['items'][1]['name'] ?? '') == self::PropertyTile)) {
                if ($NoPTZ) {
                    $Element['items'] = [['type' => 'Label', 'caption' => 'The device reports no PTZ for this video line.']];
                    continue;
                }
                foreach ($Element['items'][2]['items'] as &$Item) {
                    $Item['visible'] = $Tile;
                }
                unset($Item);
                continue;
            }
            if (($Element['type'] != 'ExpansionPanel') || !isset($Element['items'][0]['name'], $Media[$Element['items'][0]['name']])) {
                continue;
            }
            $MediaID = $this->FindIDForIdent($Media[$Element['items'][0]['name']]);
            if ($MediaID > 0) {
                $Element['items'][] = [
                    'type'    => 'PopupButton',
                    'caption' => 'Show stream',
                    'popup'   => [
                        'caption' => 'Preview',
                        'items'   => [['type' => 'Image', 'center' => true, 'mediaID' => $MediaID]]
                    ]
                ];
            }
        }
        unset($Element);
        if ($NoPTZ) {
            foreach ($Form['actions'] as &$Action) {
                if (($Action['type'] == 'ExpansionPanel') && ($Action['caption'] == 'Test PTZ control (according to Bosch documentation)')) {
                    $Action['visible'] = false;
                }
            }
            unset($Action);
        }
        return json_encode($Form);
    }

    /**
     * Eigene Kachel: Stream über den Proxy von Symcon mit PTZ-Steuerung (nach ONVIF Media Stream).
     */
    public function GetVisualizationTile(): string
    {
        if ($this->ReadAttributeInteger(self::AttributePTZ) == self::PTZNo) {
            // Kanal ohne PTZ: nur der Stream
            return str_replace('%%controls%%', '', file_get_contents(__DIR__ . '/tile.html'))
                . '<script>window.tileData = ' . json_encode($this->GetTileData()) . ';</script>';
        }
        $Size = min(max($this->ReadPropertyInteger(self::PropertyTileControlSize), 50), 400);
        $Opacity = sprintf('%F', min(max($this->ReadPropertyInteger(self::PropertyTileControlOpacity), 10), 100) / 100);
        $Controls = '<div id="controls">'
            . $this->GetControlSVG('ZoomControl.svg', (int) ($Size / 4), $Size, $Opacity)
            . $this->GetControlSVG('PanTiltControl.svg', $Size, $Size, $Opacity)
            . '</div>';
        $Presets = min(max($this->ReadPropertyInteger(self::PropertyTilePresets), 0), BVIPPTZ::MaxPreset);
        if ($Presets > 0) {
            $Controls .= '<div id="presets">';
            for ($Preset = 1; $Preset <= $Presets; $Preset++) {
                $Controls .= '<button type="button" data-preset="' . $Preset . '">' . $Preset . '</button>';
            }
            $Controls .= '</div>';
        }
        return str_replace('%%controls%%', $Controls, file_get_contents(__DIR__ . '/tile.html'))
            . '<script>window.tileData = ' . json_encode($this->GetTileData()) . ';</script>';
    }

    /**
     * Aktualisiert die Adressen der Medienobjekte und legt gewählte bei Bedarf an (Instanz-Funktion BVIP_RequestState).
     * Die Zugangsdaten stammen aus dem Splitter und stehen nur im Medienobjekt:
     * Symcon holt den Stream serverseitig ab, sie erreichen nie den Browser.
     */
    public function RequestState(): bool
    {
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
        $Line = $this->ReadPropertyInteger(BVIPProperty::Line);
        if ($this->ReadPropertyBoolean(self::PropertyMJPEG)) {
            $Url = 'http://' . $Auth . $Host . '/push.jpg?JpegSize=' . $this->ReadPropertyString(self::PropertyJPEGSize)
                . '&JpegCam=' . $Line . '&JpegQuality=' . $this->ReadPropertyInteger(self::PropertyJPEGQuality);
            $this->SetMediaStream(self::MediaMJPEG, 'Stream (MJPEG)', $Url);
        }
        if ($this->ReadPropertyBoolean(self::PropertyRTSP)) {
            $Url = 'rtsp://' . $Auth . $Host . '?line=' . $Line . '&inst=' . $this->ReadPropertyInteger(self::PropertyStream);
            $this->SetMediaStream(self::MediaRTSP, 'Stream (RTSP)', $Url);
        }
        $this->ReadPTZAvailable();
        return true;
    }

    /**
     * PTZ: kontinuierliche Bewegung. 0 stoppt die jeweilige Achse.
     * Ungetestet (kein PTZ-Gerät), Payload nach Bosch-Doku.
     *
     * @param int $Pan  -15 (links) bis 15 (rechts)
     * @param int $Tilt -15 (runter) bis 15 (hoch)
     * @param int $Zoom -7 (weit) bis 7 (nah)
     */
    public function PTZMove(int $Pan, int $Tilt, int $Zoom): bool
    {
        if ((abs($Pan) > BVIPPTZ::MaxSpeedPanTilt) || (abs($Tilt) > BVIPPTZ::MaxSpeedPanTilt) || (abs($Zoom) > BVIPPTZ::MaxSpeedZoom)) {
            echo $this->Translate('Speed out of range. Pan and tilt: -15 to 15, zoom: -7 to 7.') . PHP_EOL;
            return false;
        }
        return $this->SendBicom(BVIPPTZ::Move($Pan, $Tilt, $Zoom));
    }

    /**
     * PTZ: alle Bewegungen stoppen.
     */
    public function PTZStop(): bool
    {
        return $this->SendBicom(BVIPPTZ::Stop());
    }

    /**
     * PTZ: Preset (1–99) anfahren.
     */
    public function PTZGotoPreset(int $Preset): bool
    {
        if (!BVIPPTZ::IsValidPreset($Preset)) {
            echo $this->Translate('Preset must be between 1 and 99.') . PHP_EOL;
            return false;
        }
        return $this->SendBicom(BVIPPTZ::GotoPreset($Preset));
    }

    /**
     * PTZ: aktuelle Position als Preset (1–99) speichern.
     */
    public function PTZSetPreset(int $Preset): bool
    {
        if (!BVIPPTZ::IsValidPreset($Preset)) {
            echo $this->Translate('Preset must be between 1 and 99.') . PHP_EOL;
            return false;
        }
        return $this->SendBicom(BVIPPTZ::SetPreset($Preset));
    }

    /**
     * Aktionen der Kachel.
     */
    protected function ProcessAction(string $Ident, mixed $Value): bool
    {
        switch ($Ident) {
            case 'TileReload':
                // Die Kachel fordert beim Start ihre Daten an (frischer Token für den Stream)
                $this->UpdateVisualizationValue(json_encode($this->GetTileData()));
                return true;
            case 'PTZStart':
                if (!array_key_exists((string) $Value, self::TileDirections)) {
                    return false;
                }
                [$Axis, $Sign] = self::TileDirections[(string) $Value];
                $Speed = [0, 0, 0];
                $Max = ($Axis == 2) ? BVIPPTZ::MaxSpeedZoom : BVIPPTZ::MaxSpeedPanTilt;
                $Speed[$Axis] = $Sign * min(max($this->ReadPropertyInteger(self::PropertyTilePTZSpeed), 1), $Max);
                $this->PTZMove($Speed[0], $Speed[1], $Speed[2]);
                return true;
            case 'PTZStop':
                $this->PTZStop();
                return true;
            case 'PTZPreset':
                $this->PTZGotoPreset((int) $Value);
                return true;
        }
        return false;
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
    }

    /**
     * Daten der Kachel: Adresse des Streams über den Proxy von Symcon (mit Token, ohne Zugangsdaten)
     * oder ein Hinweis, wenn kein Medienobjekt vorhanden ist. RTSP wird bevorzugt.
     */
    private function GetTileData(): array
    {
        $MediaID = $this->FindIDForIdent(self::MediaRTSP);
        if (!$MediaID) {
            $MediaID = $this->FindIDForIdent(self::MediaMJPEG);
        }
        if (!$MediaID) {
            return ['message' => 'No media object for the stream. Please enable RTSP or MJPEG.'];
        }
        $Key = urlencode(base64_encode('token:' . IPS_CreateTemporaryMediaStreamToken($MediaID, self::StreamTokenLifetime)));
        return ['stream' => '/proxy/' . $MediaID . '?authorization=' . $Key];
    }

    /**
     * Bedienelement der Kachel (SVG aus dem ONVIF-Modul desselben Autors) mit Größe und Deckkraft.
     */
    private function GetControlSVG(string $File, int $Width, int $Height, string $Opacity): string
    {
        return str_replace(
            ['%%InstanceId%%', '%%width%%', '%%height', '%%opacity%%'],
            [(string) $this->InstanceID, (string) $Width, (string) $Height, $Opacity],
            file_get_contents(__DIR__ . '/' . $File)
        );
    }

    /**
     * Sendet einen BICOM-Befehl an den Videokanal dieser Instanz.
     */
    private function SendBicom(string $Payload): bool
    {
        if ($this->ReadAttributeInteger(self::AttributePTZ) == self::PTZNo) {
            echo $this->Translate('This camera has no PTZ.') . PHP_EOL;
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_BICOM_COMMAND;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        $RCPData->Payload = $Payload;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('PTZ command failed', $Reply);
            return false;
        }
        return true;
    }

    /**
     * Liest, ob der Videokanal PTZ hat. Optional: Fehler nur im Debug, das Ergebnis bleibt dann unbekannt.
     */
    private function ReadPTZAvailable(): void
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_PTZ_CONTROLLER_AVAILABLE;
        $RCPData->DataType = RCPDataType::RCP_F_FLAG;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $this->ReadPropertyInteger(BVIPProperty::Line);
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->SendDebug('PTZ available', RCPError::ToString($Reply->Error), 0);
            return;
        }
        // CONF_PTZ_CONTROLLER_AVAILABLE meldet nur einen von der Videoanalyse nutzbaren (eingebauten) Controller.
        // Encoder steuern einen externen Kopf über die serielle Schnittstelle; dort meldet der Befehl false (live geprüft).
        $Available = (bool) $Reply->Payload || $this->HasSerialPTZ();
        $this->SendDebug('PTZ available', $Available ? 'yes' : 'no', 0);
        $this->WriteAttributeInteger(self::AttributePTZ, $Available ? self::PTZYes : self::PTZNo);
    }

    /**
     * Typ der eigenen Kachel: ab Symcon 9.1 auch im Vollbild (maximiert) als HTML-Kachel, davor nur im Raster.
     * Die Kernel-Konstante dient nur zur Erkennung der Version.
     */
    private function GetTileVisualizationType(): int
    {
        return defined('INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN') ? self::VisualizationTypeHTMLFullscreen : self::VisualizationTypeHTML;
    }

    /**
     * Prüft, ob eine serielle Schnittstelle des Geräts einen PTZ-Kopf steuert (CONF_SERIAL_PORT_APP_VAL:
     * 0 Terminal, 255 transparent, sonst Kameratyp bzw. BICOM-Weiterleitung).
     * Die Schnittstelle ist ein Bus (z. B. RS-485) für alle Videokanäle: Der Encoder adressiert den Kopf
     * eines Kanals selbst (Kamera-ID des ersten Kanals + Kanal - 1), BICOM-Befehle tragen nur den Videokanal.
     */
    private function HasSerialPTZ(): bool
    {
        for ($Port = 1; $Port <= $this->GetNbrOfSerialPorts(); $Port++) {
            $RCPData = new RCPData();
            $RCPData->Tag = RCPTag::TAG_SERIAL_PORT_APP_VAL;
            $RCPData->DataType = RCPDataType::RCP_T_OCTET;
            $RCPData->RW = RCPReadWrite::RCP_DO_READ;
            $RCPData->Num = $Port;
            $Reply = $this->Send($RCPData);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->SendDebug('Serial port ' . $Port, RCPError::ToString($Reply->Error), 0);
                continue;
            }
            $Mode = (int) $Reply->Payload;
            $this->SendDebug('Serial port ' . $Port, 'mode ' . $Mode, 0);
            if (($Mode != self::SerialModeTerminal) && ($Mode != self::SerialModeTransparent)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Löscht das Medienobjekt mit dem Ident, falls vorhanden (Haken in der Konfiguration abgewählt).
     */
    private function DeleteMediaStream(string $Ident): void
    {
        $MediaID = $this->FindIDForIdent($Ident);
        if ($MediaID > 0) {
            IPS_DeleteMedia($MediaID, false);
        }
    }

    /**
     * Legt ein Medienobjekt (Stream) unterhalb der Instanz an bzw. aktualisiert seine Adresse.
     */
    private function SetMediaStream(string $Ident, string $Name, string $Url): void
    {
        $MediaID = $this->FindIDForIdent($Ident);
        if ($MediaID == 0) {
            $MediaID = IPS_CreateMedia(MEDIATYPE_STREAM);
            IPS_SetParent($MediaID, $this->InstanceID);
            IPS_SetName($MediaID, $Name);
            IPS_SetIdent($MediaID, $Ident);
        }
        if (IPS_GetMedia($MediaID)['MediaFile'] != $Url) {
            IPS_SetMediaFile($MediaID, $Url, false);
        }
        // Zugangsdaten nie im Klartext im Debug ausgeben
        $this->SendDebug($Ident, preg_replace('#//[^@/]*@#', '//***:***@', $Url), 0);
    }
}

/* @} */
