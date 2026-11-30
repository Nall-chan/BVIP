<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPBase.php';
require_once __DIR__ . '/../libs/BVIPPTZ.php';

/*
 * @addtogroup bvip
 * @{
 *
 * @package       BVIP
 * @file          module.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 * @version       3.1
 *
 */

/**
 * BVIPCamImages Klasse implementiert eine Device für die Darstellung des Videobildes.
 * Erweitert BVIPBase.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.1
 *
 * @example <b>Ohne</b>
 */
class BVIPCamImages extends BVIPBase
{
    /** Ident des Medienobjekts für den MJPEG-Stream (HTTP, klassisches WebFront) */
    private const MediaMJPEG = 'MJPEG';
    /** Ident des Medienobjekts für den RTSP-Stream (H.264, Kachel-Visualisierung) */
    private const MediaRTSP = 'RTSP';
    /** Darstellung der Instanz: Standard bzw. eigene HTML-Kachel (Wert von INSTANCE_VISUALIZATION_TYPE_HTML, die Konstante fehlt vor 9.1) */
    private const VisualizationTypeDefault = 0;
    private const VisualizationTypeHTML = 1;
    /** Gültigkeit des Tokens für den Stream über den Proxy von Symcon in Sekunden (wie im ONVIF-Modul) */
    private const StreamTokenLifetime = 900;
    /** Richtungen der Bedienelemente der Kachel => Achse (0 = Pan, 1 = Tilt, 2 = Zoom) und Vorzeichen */
    private const TileDirections = [
        'left'  => [0, -1],
        'right' => [0, 1],
        'up'    => [1, 1],
        'down'  => [1, -1],
        'near'  => [2, 1],
        'far'   => [2, -1]
    ];
    protected static $RCPTags = [];

    /**
     * Interne Funktion des SDK.
     */
    public function Create()
    {
        parent::Create();
        $this->RegisterPropertyBoolean('Rename', false);
        $this->RegisterPropertyInteger('Line', 1);
        $this->RegisterPropertyBoolean('MJPEG', false);
        $this->RegisterPropertyString('JPEGSize', 'XL');
        $this->RegisterPropertyInteger('JPEGQuality', 5);
        $this->RegisterPropertyBoolean('RTSP', true);
        $this->RegisterPropertyInteger('Stream', 1);
        $this->RegisterPropertyBoolean('Tile', true);
        $this->RegisterPropertyBoolean('TilePTZ', false);
        $this->RegisterPropertyInteger('TilePTZSpeed', 8);
        $this->RegisterPropertyInteger('TileControlSize', 150);
        $this->RegisterPropertyInteger('TileControlOpacity', 70);
        $this->RegisterPropertyInteger('TilePresets', 0);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges()
    {
        parent::ApplyChanges();
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        // Abgewählte Medienobjekte löschen: Der Haken in der Konfiguration ist die Entscheidung des Nutzers
        if (!$this->ReadPropertyBoolean('MJPEG')) {
            $this->DeleteMediaStream(self::MediaMJPEG);
        }
        if (!$this->ReadPropertyBoolean('RTSP')) {
            $this->DeleteMediaStream(self::MediaRTSP);
        }
        $this->SetVisualizationType($this->ReadPropertyBoolean('Tile') ? self::VisualizationTypeHTML : self::VisualizationTypeDefault);

        if ($this->HasActiveParent()) {
            $this->IOChangeState(IS_ACTIVE);
        }
    }

    public function GetConfigurationForm()
    {
        $data = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $data['elements'][0]['options'] = $this->GetVideoLineOptions();
        return json_encode($data);
    }

    public function RequestAction($Ident, $Value)
    {
        if (parent::RequestAction($Ident, $Value)) {
            return true;
        }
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
                $Speed[$Axis] = $Sign * min(max($this->ReadPropertyInteger('TilePTZSpeed'), 1), $Max);
                return $this->PTZMove($Speed[0], $Speed[1], $Speed[2]);
            case 'PTZStop':
                return $this->PTZStop();
            case 'PTZPreset':
                return $this->PTZGotoPreset((int) $Value);
        }
        return false;
    }

    /**
     * Eigene Kachel: Stream über den Proxy von Symcon, optional mit PTZ-Bedienung (nach ONVIF Media Stream).
     */
    public function GetVisualizationTile()
    {
        $Controls = '';
        if ($this->ReadPropertyBoolean('TilePTZ')) {
            $Size = min(max($this->ReadPropertyInteger('TileControlSize'), 50), 400);
            $Opacity = sprintf('%F', min(max($this->ReadPropertyInteger('TileControlOpacity'), 10), 100) / 100);
            $Controls = '<div id="controls">'
                . $this->GetControlSVG('ZoomControl.svg', (int) ($Size / 4), $Size, $Opacity)
                . $this->GetControlSVG('PanTiltControl.svg', $Size, $Size, $Opacity)
                . '</div>';
            $Presets = min(max($this->ReadPropertyInteger('TilePresets'), 0), BVIPPTZ::MaxPreset);
            if ($Presets > 0) {
                $Controls .= '<div id="presets">';
                for ($Preset = 1; $Preset <= $Presets; $Preset++) {
                    $Controls .= '<button type="button" data-preset="' . $Preset . '">' . $Preset . '</button>';
                }
                $Controls .= '</div>';
            }
        }
        return str_replace('%%controls%%', $Controls, file_get_contents(__DIR__ . '/tile.html'))
            . '<script>window.tileData = ' . json_encode($this->GetTileData()) . ';</script>';
    }

    /**
     * Aktualisiert die Adressen der Medienobjekte (legt sie bei Bedarf an).
     * Die Zugangsdaten stammen aus dem Splitter und stehen nur im Medienobjekt:
     * Symcon holt den Stream serverseitig ab, sie erreichen nie den Browser.
     */
    public function RequestState()
    {
        $Host = '';
        $User = '';
        $Pass = '';
        $ParentId = $this->ParentID;
        if ($ParentId > 0) {
            $IOId = @IPS_GetInstance($ParentId)['ConnectionID'];
            $User = IPS_GetProperty($ParentId, 'User');
            $Pass = IPS_GetProperty($ParentId, 'Password');
            if ($IOId > 0) {
                $Host = IPS_GetProperty($IOId, 'Host');
            }
        }
        if ($Host == '') {
            return false;
        }
        $Auth = ($Pass != '') ? rawurlencode($User) . ':' . rawurlencode($Pass) . '@' : '';
        $Line = $this->ReadPropertyInteger('Line');

        if ($this->ReadPropertyBoolean('MJPEG')) {
            $Url = 'http://' . $Auth . $Host . '/push.jpg?JpegSize=' . $this->ReadPropertyString('JPEGSize')
                . '&JpegCam=' . $Line . '&JpegQuality=' . $this->ReadPropertyInteger('JPEGQuality');
            $this->SetMediaStream(self::MediaMJPEG, 'Stream (MJPEG)', $Url);
        }
        if ($this->ReadPropertyBoolean('RTSP')) {
            $Url = 'rtsp://' . $Auth . $Host . '?line=' . $Line . '&inst=' . $this->ReadPropertyInteger('Stream');
            $this->SetMediaStream(self::MediaRTSP, 'Stream (RTSP)', $Url);
        }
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
    public function PTZMove(int $Pan, int $Tilt, int $Zoom)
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
    public function PTZStop()
    {
        return $this->SendBicom(BVIPPTZ::Stop());
    }

    /**
     * PTZ: Preset (1–99) anfahren.
     */
    public function PTZGotoPreset(int $Preset)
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
    public function PTZSetPreset(int $Preset)
    {
        if (!BVIPPTZ::IsValidPreset($Preset)) {
            echo $this->Translate('Preset must be between 1 and 99.') . PHP_EOL;
            return false;
        }
        return $this->SendBicom(BVIPPTZ::SetPreset($Preset));
    }
    public function RequestName()
    {
        $Line = $this->ReadPropertyInteger('Line');
        if ($Line == 0) {
            trigger_error($this->InstanceID . ':' . $this->Translate('Videoline not valid.'), E_USER_NOTICE);

            return false;
        }
        if ($this->ReadNbrOfVideoIn() < $Line) {
            trigger_error($this->InstanceID . ':' . $this->Translate('Videoline not valid.'), E_USER_NOTICE);

            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CAMNAME;
        $RCPData->DataType = RCPDataType::RCP_P_UNICODE;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = $Line;
        $RCPReplyData = $this->Send($RCPData);
        /* @var $RCPReplyData RCPData */
        if ($RCPReplyData->Error == RCPError::RCP_ERROR_NO_ERROR) {
            if (IPS_GetName($this->InstanceID) != $RCPReplyData->Payload) {
                IPS_SetName($this->InstanceID, $RCPReplyData->Payload);
            }

            return true;
        }
        if ($RCPReplyData->Error != RCPError::RCP_ERROR_SEND_ERROR) {
            trigger_error($this->InstanceID . ':' . $this->Translate('Read name of videoline ') . $Line . ' - ' . $this->Translate(RCPError::ToString($RCPReplyData->Error)), E_USER_NOTICE);
        }

        return false;
    }

    public function SetName(string $Name, string $Ident)
    {
        $Line = $this->ReadPropertyInteger('Line');
        if ($Line == 0) {
            trigger_error($this->InstanceID . ':' . $this->Translate('Videoline not valid.'), E_USER_NOTICE);

            return false;
        }
        if ($this->ReadNbrOfVideoIn() < $Line) {
            trigger_error($this->InstanceID . ':' . $this->Translate('Videoline not valid.'), E_USER_NOTICE);

            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CAMNAME;
        $RCPData->DataType = RCPDataType::RCP_P_UNICODE;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Payload = $Name;
        $RCPData->Num = $Line;
        $RCPReplyData = $this->Send($RCPData);
        /* @var $RCPReplyData RCPData */
        if ($RCPReplyData->Error == RCPError::RCP_ERROR_NO_ERROR) {
            if ($this->ReadPropertyBoolean('Rename') && (IPS_GetName($this->InstanceID) != $Name)) {
                IPS_SetName($this->InstanceID, $Name);
            }

            return true;
        }
        if ($RCPReplyData->Error != RCPError::RCP_ERROR_SEND_ERROR) {
            trigger_error($this->InstanceID . ':' . $this->Translate('Write name of videoline ') . $Line . ' - ' . $this->Translate(RCPError::ToString($RCPReplyData->Error)), E_USER_NOTICE);
        }

        return false;
    }

    protected function IOChangeState($State)
    {
        parent::IOChangeState($State);
        if ($State == IS_ACTIVE) {
            if ($this->ReadPropertyBoolean('Rename') === true) {
                $this->RequestName();
            }
            if ($this->ReadNbrOfVideoIn() >= $this->ReadPropertyInteger('Line')) {
                $this->SetStatus(IS_ACTIVE);
                $this->RequestState();
            } else {
                $this->SetStatus(IS_EBASE + 2);
                trigger_error($this->InstanceID . ':' . $this->Translate('Videoline not valid.'), E_USER_NOTICE);
            }
        }
    }
    protected function DecodeRCPEvent(RCPData $RCPData)
    {
    }

    /**
     * Legt ein Medienobjekt (Stream) unterhalb der Instanz an bzw. aktualisiert seine Adresse.
     * Abgewählte Medienobjekte löscht ApplyChanges.
     *
     * @param string $Ident Ident des Medienobjekts.
     * @param string $Name  Name beim Anlegen.
     * @param string $Url   Adresse des Streams inkl. Zugangsdaten.
     */
    /**
     * Daten der Kachel: Adresse des Streams über den Proxy von Symcon (mit Token, ohne Zugangsdaten)
     * oder ein Hinweis, wenn kein Medienobjekt vorhanden ist. RTSP wird bevorzugt.
     */
    private function GetTileData(): array
    {
        $MediaID = @$this->GetIDForIdent(self::MediaRTSP);
        if (!$MediaID) {
            $MediaID = @$this->GetIDForIdent(self::MediaMJPEG);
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
     * Löscht das Medienobjekt mit dem Ident, falls vorhanden (Haken in der Konfiguration abgewählt).
     *
     * @param string $Ident Ident des Medienobjekts.
     */
    /**
     * Sendet einen BICOM-Befehl an den Videokanal dieser Instanz.
     *
     * @param string $Payload BICOM-Payload (siehe BVIPPTZ).
     *
     * @return bool True bei Erfolg.
     */
    private function SendBicom(string $Payload): bool
    {
        if (!$this->HasActiveParent()) {
            echo $this->Translate('Instance has no active parent.') . PHP_EOL;
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_BICOM_COMMAND;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $this->ReadPropertyInteger('Line');
        $RCPData->Payload = $Payload;
        $RCPReplyData = $this->Send($RCPData);
        if ($RCPReplyData->Error != RCPError::RCP_ERROR_NO_ERROR) {
            echo $this->Translate('PTZ command failed') . ': ' . $this->Translate(RCPError::ToString($RCPReplyData->Error)) . PHP_EOL;
            return false;
        }
        return true;
    }
    private function DeleteMediaStream(string $Ident)
    {
        $MediaID = @$this->GetIDForIdent($Ident);
        if ($MediaID > 0) {
            IPS_DeleteMedia($MediaID, false);
        }
    }

    private function SetMediaStream(string $Ident, string $Name, string $Url)
    {
        $MediaID = @$this->GetIDForIdent($Ident);
        if ($MediaID == false) {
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
