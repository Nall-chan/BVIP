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
 * RCPPlusCameraImages: Medienobjekte für den Stream eines Videokanals (RTSP, MJPEG), Snapshot (JPEG) als Bild, eigene Kachel und PTZ.
 *
 * @property array $WebAccess Beim Gerät erfragtes Protokoll und Port für HTTP-Abrufe, wenn der Splitter auf RCP+ steht.
 */
class RCPPlusCameraImages extends BVIPLineBase
{
    /** Ident des Medienobjekts für den MJPEG-Stream (HTTP, klassisches WebFront) */
    private const MediaMJPEG = 'MJPEG';
    /** Ident des Medienobjekts für den RTSP-Stream (H.264, Kachel-Visualisierung) */
    private const MediaRTSP = 'RTSP';
    /** Ident des Bild-Medienobjekts für den Snapshot (JPEG per HTTP, alle x Sekunden oder per Skript) */
    private const MediaSnapshot = 'SNAPSHOT';
    /** Eigenschaften des Snapshots (Bildgröße und Qualität getrennt vom MJPEG-Stream) */
    private const PropertySnapshot = 'Snapshot';
    private const PropertySnapshotSize = 'SnapshotSize';
    private const PropertySnapshotQuality = 'SnapshotQuality';
    private const PropertySnapshotInterval = 'SnapshotInterval';
    private const PropertySnapshotCaching = 'SnapshotCaching';
    /** Timer bzw. Aktion für den zyklischen Snapshot */
    private const TimerSnapshot = 'UpdateImage';
    /**
     * Zeitgrenzen für das Laden des Snapshots in Millisekunden. Der Verbindungsaufbau enthält bei HTTPS den TLS-Handshake,
     * der an Bosch-Geräten bis ca. 10 s dauert (live an .111); die Gesamtzeit gilt zusätzlich zum Verbindungsaufbau.
     */
    private const SnapshotConnectTimeout = 2000;
    private const SnapshotConnectTimeoutTLS = 15000;
    private const SnapshotTimeout = 10000;
    /** Eigenschaften */
    private const PropertyMJPEG = 'MJPEG';
    private const PropertyJPEGSize = 'JPEGSize';
    private const PropertyJPEGQuality = 'JPEGQuality';
    private const PropertyRTSP = 'RTSP';
    private const PropertyStream = 'Stream';
    private const PropertyTilePresets = 'TilePresets';
    /** Bereich der PTZ-Einstellungen in form.json (wird ohne PTZ durch einen Hinweis ersetzt) */
    private const FormPanelPTZ = 'PTZ control';
    /** Steuerungsverhalten: Richtung je Achse umkehren (gilt für alle PTZ-Befehle) */
    private const PropertyInvertPan = 'InvertPan';
    private const PropertyInvertTilt = 'InvertTilt';
    private const PropertyInvertZoom = 'InvertZoom';
    /** Geschwindigkeit der Bedienung in der Kachel je Achse (Stufen des Geräts) */
    private const PropertySpeedPan = 'SpeedPan';
    private const PropertySpeedTilt = 'SpeedTilt';
    private const PropertySpeedZoom = 'SpeedZoom';
    /** Größe und Deckkraft der Bedienelemente der Kachel */
    private const PropertyPanTiltWidth = 'PanTiltWidth';
    private const PropertyPanTiltHeight = 'PanTiltHeight';
    private const PropertyPanTiltOpacity = 'PanTiltOpacity';
    private const PropertyZoomWidth = 'ZoomWidth';
    private const PropertyZoomHeight = 'ZoomHeight';
    private const PropertyZoomOpacity = 'ZoomOpacity';
    /** Grenzen der Bedienelemente in Pixel bzw. Prozent */
    private const ControlSizeMin = 20;
    private const ControlSizeMax = 400;
    private const ControlOpacityMin = 10;
    private const ControlOpacityMax = 100;
    /**
     * Darstellung der Instanz: eigene HTML-Kachel bzw. HTML-Kachel auch im Vollbild (ab 9.1).
     * Werte von INSTANCE_VISUALIZATION_TYPE_*; die Konstanten fehlen in älteren Versionen und werden nie direkt genutzt.
     */
    private const VisualizationTypeHTML = 1;
    private const VisualizationTypeHTMLFullscreen = 2;
    /** Gültigkeit des Tokens für den Stream über den Proxy von Symcon in Sekunden (wie im ONVIF-Modul) */
    private const StreamTokenLifetime = 900;
    /** Texte der Kachel (Schlüssel der locale.json), Rückfall für translate() ohne Visualisierung */
    private const TileTexts = ['Reload', 'No video image', 'No media object for the stream. Please enable RTSP or MJPEG.', 'Left', 'Up', 'Right', 'Down', 'Zoom in', 'Zoom out'];
    /** Flags für JSON, das in das Skript der Kachel eingebettet wird */
    private const TileJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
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
        $this->RegisterPropertyInteger(self::PropertyTilePresets, 0);
        $this->RegisterPropertyBoolean(self::PropertyInvertPan, false);
        $this->RegisterPropertyBoolean(self::PropertyInvertTilt, false);
        $this->RegisterPropertyBoolean(self::PropertyInvertZoom, false);
        $this->RegisterPropertyInteger(self::PropertySpeedPan, 8);
        $this->RegisterPropertyInteger(self::PropertySpeedTilt, 8);
        $this->RegisterPropertyInteger(self::PropertySpeedZoom, BVIPPTZ::MaxSpeedZoom);
        $this->RegisterPropertyInteger(self::PropertyPanTiltWidth, 100);
        $this->RegisterPropertyInteger(self::PropertyPanTiltHeight, 100);
        $this->RegisterPropertyInteger(self::PropertyPanTiltOpacity, 60);
        $this->RegisterPropertyInteger(self::PropertyZoomWidth, 50);
        $this->RegisterPropertyInteger(self::PropertyZoomHeight, 100);
        $this->RegisterPropertyInteger(self::PropertyZoomOpacity, 60);
        $this->RegisterPropertyBoolean(self::PropertySnapshot, false);
        $this->RegisterPropertyString(self::PropertySnapshotSize, 'XL');
        $this->RegisterPropertyInteger(self::PropertySnapshotQuality, 5);
        $this->RegisterPropertyInteger(self::PropertySnapshotInterval, 0);
        $this->RegisterPropertyBoolean(self::PropertySnapshotCaching, true);
        $this->RegisterAttributeInteger(self::AttributePTZ, self::PTZUnknown);
        $this->RegisterTimer(self::TimerSnapshot, 0, 'IPS_RequestAction($_IPS["TARGET"], "' . self::TimerSnapshot . '", 0);');
        $this->WebAccess = [];
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        // Eigene Kachel immer anbieten: Ob sie oder die Medienobjekte (einzelnes Element, Liste) erscheinen, wählt der Nutzer in der Kachel-Visualisierung
        $this->SetVisualizationType($this->GetTileVisualizationType());
        // Der Timer startet erst, wenn der Videokanal aktiv ist (RequestState)
        $this->SetTimerInterval(self::TimerSnapshot, 0);
        $this->WebAccess = [];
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
        if (!$this->ReadPropertyBoolean(self::PropertySnapshot)) {
            $this->DeleteMediaStream(self::MediaSnapshot);
        }
        $this->PushTile();
    }

    /**
     * Interne Funktion des SDK.
     * Ergänzt in den Bereichen RTSP und MJPEG eine Vorschau des Medienobjekts im Popup (wie ONVIF Media Stream).
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(parent::GetConfigurationForm(), true);
        $Media = [self::PropertyRTSP => self::MediaRTSP, self::PropertyMJPEG => self::MediaMJPEG, self::PropertySnapshot => self::MediaSnapshot];
        // Meldet das Gerät für diesen Kanal kein PTZ, ersetzt ein Hinweis die PTZ-Optionen
        $NoPTZ = ($this->ReadAttributeInteger(self::AttributePTZ) == self::PTZNo);
        foreach ($Form['elements'] as &$Element) {
            if (($Element['type'] == 'ExpansionPanel') && (($Element['caption'] ?? '') == self::FormPanelPTZ)) {
                if ($NoPTZ) {
                    $Element['items'] = [['type' => 'Label', 'caption' => 'The device reports no PTZ for this video line.']];
                    continue;
                }
                continue;
            }
            if (($Element['type'] != 'ExpansionPanel') || !isset($Element['items'][0]['name'], $Media[$Element['items'][0]['name']])) {
                continue;
            }
            $MediaID = $this->FindIDForIdent($Media[$Element['items'][0]['name']]);
            if ($MediaID > 0) {
                $Element['items'][] = [
                    'type'    => 'PopupButton',
                    'caption' => ($Element['items'][0]['name'] == self::PropertySnapshot) ? 'Show image' : 'Show stream',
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
     * Eigene Kachel: Stream über den Proxy von Symcon mit PTZ-Steuerung (gleich aufgebaut wie ONVIF Media Stream).
     */
    public function GetVisualizationTile(): string
    {
        $Config = [
            'data'  => $this->GetTileData(),
            'texts' => array_combine(self::TileTexts, array_map(fn (string $Text): string => $this->Translate($Text), self::TileTexts))
        ];
        return str_replace('/*CONFIG*/null', json_encode($Config, self::TileJsonFlags), file_get_contents(__DIR__ . '/tile.html'));
    }

    /**
     * Aktualisiert die Adressen der Medienobjekte und legt gewählte bei Bedarf an (Instanz-Funktion BVIP_RequestState).
     * Die Zugangsdaten stammen aus dem Splitter und stehen nur im Medienobjekt:
     * Symcon holt den Stream serverseitig ab, sie erreichen nie den Browser.
     */
    public function RequestState(): bool
    {
        $Access = $this->GetDeviceAccess();
        if (count($Access) == 0) {
            echo $this->Translate('Instance has no active parent.') . PHP_EOL;
            return false;
        }
        // Splitter auf RCP+: HTTP bzw. HTTPS beim Gerät erfragen (Ergebnis im Buffer, gilt bis zur nächsten Verbindung)
        if (IPS_GetProperty($this->ParentID, BVIPProperty::Transport) == BVIPTransport::RCP) {
            $this->WebAccess = $this->ReadWebAccess();
            $Access = $this->GetDeviceAccess();
        }
        $Auth = ($Access['Pass'] != '') ? rawurlencode($Access['User']) . ':' . rawurlencode($Access['Pass']) . '@' : '';
        $Line = $this->ReadPropertyInteger(BVIPProperty::Line);
        if ($this->ReadPropertyBoolean(self::PropertyMJPEG)) {
            // Symcon holt den Stream selbst; scheitert er an einem Zertifikat, liegt das außerhalb des Moduls (Entscheidung Nutzer)
            $Url = $Access['Scheme'] . '://' . $Auth . $Access['HostPort'] . '/push.jpg?JpegSize=' . $this->ReadPropertyString(self::PropertyJPEGSize)
                . '&JpegCam=' . $Line . '&JpegQuality=' . $this->ReadPropertyInteger(self::PropertyJPEGQuality);
            $this->SetMediaStream(self::MediaMJPEG, 'Stream (MJPEG)', $Url);
        }
        if ($this->ReadPropertyBoolean(self::PropertyRTSP)) {
            $Url = 'rtsp://' . $Auth . $Access['Host'] . '?line=' . $Line . '&inst=' . $this->ReadPropertyInteger(self::PropertyStream);
            $this->SetMediaStream(self::MediaRTSP, 'Stream (RTSP)', $Url);
        }
        if ($this->ReadPropertyBoolean(self::PropertySnapshot)) {
            // Zusatzfunktion: Fehler beim ersten Snapshot nur im Debug, der Stream ist davon unabhängig
            $this->UpdateSnapshot(true);
            $this->SetTimerInterval(self::TimerSnapshot, max($this->ReadPropertyInteger(self::PropertySnapshotInterval), 0) * 1000);
        }
        $this->ReadPTZAvailable();
        $this->PushTile();
        return true;
    }

    /**
     * Lädt einen Snapshot (JPEG) des Videokanals in das Bild-Medienobjekt (Instanz-Funktion BVIP_UpdateImage).
     */
    public function UpdateImage(): bool
    {
        if (!$this->ReadPropertyBoolean(self::PropertySnapshot)) {
            echo $this->Translate('Snapshot is not enabled.') . PHP_EOL;
            return false;
        }
        return $this->UpdateSnapshot(false);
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
        // Steuerungsverhalten: z. B. für kopfüber montierte Kameras die Richtung je Achse umkehren
        $Pan = $this->ReadPropertyBoolean(self::PropertyInvertPan) ? -$Pan : $Pan;
        $Tilt = $this->ReadPropertyBoolean(self::PropertyInvertTilt) ? -$Tilt : $Tilt;
        $Zoom = $this->ReadPropertyBoolean(self::PropertyInvertZoom) ? -$Zoom : $Zoom;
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
            case self::TimerSnapshot:
                // Zyklischer Snapshot: Fehler nur im Debug, sonst füllt ein nicht erreichbares Gerät das Log
                if ($this->ReadPropertyBoolean(self::PropertySnapshot) && $this->HasActiveParent()) {
                    $this->UpdateSnapshot(true);
                }
                return true;
            case 'TileReload':
                // Die Kachel fordert beim Start ihre Daten an (frischer Token für den Stream)
                $this->PushTile();
                return true;
            case 'PTZStart':
                if (!array_key_exists((string) $Value, self::TileDirections)) {
                    return false;
                }
                [$Axis, $Sign] = self::TileDirections[(string) $Value];
                $Speed = [0, 0, 0];
                $Max = ($Axis == 2) ? BVIPPTZ::MaxSpeedZoom : BVIPPTZ::MaxSpeedPanTilt;
                $Property = [self::PropertySpeedPan, self::PropertySpeedTilt, self::PropertySpeedZoom][$Axis];
                $Speed[$Axis] = $Sign * min(max($this->ReadPropertyInteger($Property), 1), $Max);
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
     * Ohne aktive Verbindung den zyklischen Snapshot anhalten; er startet wieder mit RequestState.
     */
    protected function IOChangeState(int $State): void
    {
        if ($State != IS_ACTIVE) {
            // Beim Update der Library erreicht der Statuswechsel noch die alte Instanz ohne diesen Timer (live gesehen)
            @$this->SetTimerInterval(self::TimerSnapshot, 0);
        }
        parent::IOChangeState($State);
        if ($State != IS_ACTIVE) {
            // Steuerung der offenen Kacheln abblenden; mit neuer Verbindung sendet RequestState neue Daten
            $this->PushTile();
        }
    }

    /**
     * Sendet die aktuellen Daten an die geöffneten Kacheln.
     */
    private function PushTile(): void
    {
        $this->UpdateVisualizationValue(json_encode(['type' => 'state', 'data' => $this->GetTileData()], self::TileJsonFlags));
    }

    /**
     * Daten der Kachel. Zugangsdaten sind nicht enthalten, Symcon holt den Stream selbst ab.
     *
     * - stream: Adresse über den Proxy von Symcon mit temporärem Token, leer ohne Medienobjekt. RTSP wird bevorzugt.
     * - source: gewählter Stream, bei einer Änderung lädt die Kachel das Bild neu
     * - message: Grund, wenn es keinen Stream gibt
     * - ptzReady: Verbindung zum Gerät besteht, sonst ist die Steuerung abgeblendet
     * - panTilt, zoom: Größe (px) und Deckkraft (%) der Bedienelemente, null ohne PTZ
     * - presets: Anzahl der Preset-Tasten
     */
    private function GetTileData(): array
    {
        $MediaID = $this->FindIDForIdent(self::MediaRTSP);
        $Source = [self::MediaRTSP, $this->ReadPropertyInteger(BVIPProperty::Line), $this->ReadPropertyInteger(self::PropertyStream)];
        if (!$MediaID) {
            $MediaID = $this->FindIDForIdent(self::MediaMJPEG);
            $Source = [self::MediaMJPEG, $this->ReadPropertyInteger(BVIPProperty::Line), $this->ReadPropertyString(self::PropertyJPEGSize), $this->ReadPropertyInteger(self::PropertyJPEGQuality)];
        }
        $Stream = '';
        if ($MediaID) {
            $Stream = '/proxy/' . $MediaID . '?authorization=' . urlencode(base64_encode('token:' . IPS_CreateTemporaryMediaStreamToken($MediaID, self::StreamTokenLifetime)));
        }
        $PTZ = ($this->ReadAttributeInteger(self::AttributePTZ) != self::PTZNo);
        return [
            'stream'   => $Stream,
            'source'   => implode('/', $Source),
            'message'  => ($Stream == '') ? 'No media object for the stream. Please enable RTSP or MJPEG.' : '',
            'ptzReady' => $PTZ && $this->HasActiveParent(),
            'panTilt'  => $PTZ ? $this->GetControlSize(self::PropertyPanTiltWidth, self::PropertyPanTiltHeight, self::PropertyPanTiltOpacity) : null,
            'zoom'     => $PTZ ? $this->GetControlSize(self::PropertyZoomWidth, self::PropertyZoomHeight, self::PropertyZoomOpacity) : null,
            'presets'  => $PTZ ? min(max($this->ReadPropertyInteger(self::PropertyTilePresets), 0), BVIPPTZ::MaxPreset) : 0
        ];
    }

    /**
     * Breite und Höhe (px) sowie Deckkraft (%) eines Bedienelements der Kachel aus den Eigenschaften.
     */
    private function GetControlSize(string $PropertyWidth, string $PropertyHeight, string $PropertyOpacity): array
    {
        return [
            'width'   => min(max($this->ReadPropertyInteger($PropertyWidth), self::ControlSizeMin), self::ControlSizeMax),
            'height'  => min(max($this->ReadPropertyInteger($PropertyHeight), self::ControlSizeMin), self::ControlSizeMax),
            'opacity' => min(max($this->ReadPropertyInteger($PropertyOpacity), self::ControlOpacityMin), self::ControlOpacityMax)
        ];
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
     * Lädt einen Snapshot per HTTP (snap.jpg, Zugangsdaten aus dem Splitter, Basic oder Digest) und speichert ihn im Bild-Medienobjekt.
     *
     * @param bool $Silent Fehler nur im Debug (Timer, Verbindungsaufbau), sonst Meldung an den Aufrufer.
     */
    private function UpdateSnapshot(bool $Silent): bool
    {
        $Access = $this->GetDeviceAccess();
        if (count($Access) == 0) {
            $this->SendDebug('Snapshot', 'no active parent', 0);
            if (!$Silent) {
                echo $this->Translate('Instance has no active parent.') . PHP_EOL;
            }
            return false;
        }
        // Gleicher Weg wie der MJPEG-Stream (HTTP bzw. HTTPS laut Splitter); Zugangsdaten nie in der URL, sondern getrennt an cURL
        $Url = $Access['Scheme'] . '://' . $Access['HostPort'] . '/snap.jpg?JpegCam=' . $this->ReadPropertyInteger(BVIPProperty::Line)
            . '&JpegSize=' . rawurlencode($this->ReadPropertyString(self::PropertySnapshotSize))
            . '&JpegQuality=' . $this->ReadPropertyInteger(self::PropertySnapshotQuality);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $Url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $ConnectTimeout = ($Access['Scheme'] == 'https') ? self::SnapshotConnectTimeoutTLS : self::SnapshotConnectTimeout;
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, $ConnectTimeout);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, $ConnectTimeout + self::SnapshotTimeout);
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC | CURLAUTH_DIGEST);
        if ($Access['Scheme'] == 'https') {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $Access['Verify']);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $Access['Verify'] ? 2 : 0);
        }
        if (($Access['User'] != '') || ($Access['Pass'] != '')) {
            curl_setopt($ch, CURLOPT_USERNAME, $Access['User']);
            curl_setopt($ch, CURLOPT_PASSWORD, $Access['Pass']);
        }
        $this->SendDebug('Snapshot', $Url, 0);
        $Result = curl_exec($ch);
        $HttpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $Error = curl_error($ch);
        curl_close($ch);
        // Ein JPEG beginnt mit FF D8; Fehlerseiten des Geräts kommen teils mit HTTP 200
        if (!is_string($Result) || ($HttpCode >= 400) || (substr($Result, 0, 2) !== "\xFF\xD8")) {
            $Detail = ($Error != '') ? $Error : 'HTTP ' . $HttpCode;
            $this->SendDebug('Snapshot failed', $Detail, 0);
            if (!$Silent) {
                echo $this->Translate('Snapshot could not be loaded.') . ' (' . $Detail . ')' . PHP_EOL;
            }
            return false;
        }
        $this->SendDebug('Snapshot', strlen($Result) . ' bytes', 0);
        IPS_SetMediaContent($this->GetSnapshotMedia(), base64_encode($Result));
        return true;
    }

    /**
     * Zugang zum Gerät für HTTP-Abrufe (MJPEG, Snapshot) und RTSP: Host und Zugangsdaten aus Splitter und IO,
     * Protokoll und Port aus dem Splitter (HTTP bzw. HTTPS mit dessen Port und Zertifikatsprüfung). Steht der Splitter
     * auf RCP+, gilt das beim Gerät erfragte Protokoll (Buffer WebAccess), sonst HTTP auf Port 80.
     *
     * @return array Host, HostPort, User, Pass, Scheme, Verify; leer ohne aktiven Parent
     */
    private function GetDeviceAccess(): array
    {
        if ($this->ParentID == 0) {
            return [];
        }
        $IOId = (int) @IPS_GetInstance($this->ParentID)['ConnectionID'];
        if ($IOId == 0) {
            return [];
        }
        $Host = (string) IPS_GetProperty($IOId, 'Host');
        if ($Host == '') {
            return [];
        }
        $Transport = (int) IPS_GetProperty($this->ParentID, BVIPProperty::Transport);
        $Port = (int) IPS_GetProperty($this->ParentID, BVIPProperty::Port);
        $Verify = false;
        switch ($Transport) {
            case BVIPTransport::HTTPS:
                $Scheme = 'https';
                $Port = ($Port > 0) ? $Port : BVIPTransport::DefaultPortHTTPS;
                // Zertifikatsprüfung wie im IO (Client Socket) eingestellt
                $Verify = (bool) IPS_GetProperty($IOId, 'VerifyPeer');
                break;
            case BVIPTransport::HTTP:
                $Scheme = 'http';
                $Port = ($Port > 0) ? $Port : BVIPTransport::DefaultPortHTTP;
                break;
            default:
                // RCP+: Zertifikate der „Bosch ST Root CA“ sind nicht öffentlich, Prüfung wie im Splitter standardmäßig aus
                $Web = $this->WebAccess;
                $Scheme = $Web['Scheme'] ?? 'http';
                $Port = $Web['Port'] ?? BVIPTransport::DefaultPortHTTP;
                break;
        }
        $Default = ($Scheme == 'https') ? BVIPTransport::DefaultPortHTTPS : BVIPTransport::DefaultPortHTTP;
        return [
            'Host'     => $Host,
            'HostPort' => ($Port == $Default) ? $Host : $Host . ':' . $Port,
            'User'     => (string) IPS_GetProperty($this->ParentID, BVIPProperty::User),
            'Pass'     => (string) IPS_GetProperty($this->ParentID, BVIPProperty::Password),
            'Scheme'   => $Scheme,
            'Verify'   => $Verify
        ];
    }

    /**
     * Fragt beim Gerät die Ports für den Browser-Zugriff ab (CONF_LOCAL_HTTP_PORT, CONF_LOCAL_HTTPS_PORT; 0 = aus)
     * und wählt HTTP vor HTTPS. Ohne Antwort (z. B. Benutzer ohne Recht „service“) bleibt es bei HTTP auf Port 80.
     *
     * @return array Scheme, Port
     */
    private function ReadWebAccess(): array
    {
        $Ports = [];
        foreach (['http' => RCPTag::TAG_LOCAL_HTTP_PORT, 'https' => RCPTag::TAG_LOCAL_HTTPS_PORT] as $Scheme => $Tag) {
            $RCPData = new RCPData();
            $RCPData->Tag = $Tag;
            $RCPData->DataType = RCPDataType::RCP_T_WORD;
            $RCPData->RW = RCPReadWrite::RCP_DO_READ;
            $RCPData->Num = 0;
            $Reply = $this->Send($RCPData);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->SendDebug(RCPTag::ToString($Tag), RCPError::ToString($Reply->Error), 0);
                continue;
            }
            $Ports[$Scheme] = (int) $Reply->Payload;
        }
        $this->SendDebug('Web ports', $Ports, 0);
        foreach (['http', 'https'] as $Scheme) {
            if (($Ports[$Scheme] ?? 0) > 0) {
                return ['Scheme' => $Scheme, 'Port' => $Ports[$Scheme]];
            }
        }
        return ['Scheme' => 'http', 'Port' => BVIPTransport::DefaultPortHTTP];
    }

    /**
     * Bild-Medienobjekt des Snapshots (wird bei Bedarf angelegt); Cache im Arbeitsspeicher laut Einstellung.
     */
    private function GetSnapshotMedia(): int
    {
        $MediaID = $this->FindIDForIdent(self::MediaSnapshot);
        if ($MediaID == 0) {
            $MediaID = IPS_CreateMedia(MEDIATYPE_IMAGE);
            IPS_SetParent($MediaID, $this->InstanceID);
            IPS_SetName($MediaID, $this->Translate('Snapshot'));
            IPS_SetIdent($MediaID, self::MediaSnapshot);
            IPS_SetMediaFile($MediaID, 'media' . DIRECTORY_SEPARATOR . 'BVIP_' . $this->InstanceID . '.jpg', false);
        }
        $Cached = $this->ReadPropertyBoolean(self::PropertySnapshotCaching);
        if (IPS_GetMedia($MediaID)['MediaIsCached'] != $Cached) {
            IPS_SetMediaCached($MediaID, $Cached);
        }
        return $MediaID;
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
