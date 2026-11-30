<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPLibrary.php';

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
 * RCPPlusSplitter: Verbindung zum BVIP-Gerät per RCP+ (TCP-Port 1756 oder Tunnel über HTTP/HTTPS).
 *
 * @property string $ReplyRCPData Gesendete Anfragen (FrameID => Antwort als JSON oder null), serialisiertes Array.
 * @property string $Buffer       Empfangsbuffer (hex-kodiert).
 * @property string $Host         Adresse des Geräts (aus dem Client Socket gelesen).
 * @property int    $ParentID     InstanzID des Client Socket.
 * @property int    $FrameID      Laufende Nummer der Anfragen.
 * @property string $ClientID     ClientID der RCP+ Sitzung (hex-kodiert).
 * @property string $SessionID    SessionID der RCP+ Sitzung (hex-kodiert).
 * @property int    $LoginError   Status der letzten fehlgeschlagenen Anmeldung (0 = keine), bleibt nach dem Trennen stehen.
 */
class RCPPlusSplitter extends IPSModuleStrict
{
    use \BVIP\DebugHelper,
        \BVIP\BufferHelper,
        \BVIP\VariableHelper,
        \BVIP\Semaphore,
        \BVIP\AttributeArrayHelper,
        \BVIP\InstanceStatus {
            \BVIP\InstanceStatus::MessageSink as IOMessageSink;
            \BVIP\InstanceStatus::RegisterParent as IORegisterParent;
            \BVIP\InstanceStatus::RequestAction as IORequestAction;
        }

    /** Protokoll: RCP+ direkt über TCP-Port 1756 */
    public const TransportRCP = 0;
    /** Protokoll: RCP+ über den HTTP-Tunnel (Webserver des Geräts) */
    public const TransportHTTP = 1;
    /** Protokoll: RCP+ über den HTTP-Tunnel mit TLS */
    public const TransportHTTPS = 2;
    /** Standardport je Protokoll */
    public const DefaultPorts = [
        self::TransportRCP   => 1756,
        self::TransportHTTP  => 80,
        self::TransportHTTPS => 443
    ];
    /** Anforderung, mit der der Webserver die Verbindung an den RCP+ Server übergibt (RCP Plus Reference, Kap. 1.4) */
    public const TunnelRequest = "GET /rcp_tunnel HTTP/1.0\r\n\r\n";

    /** Eigenschaften */
    private const PropertyTransport = 'Transport';
    private const PropertyPort = 'Port';
    private const PropertyVerifyCertificate = 'VerifyCertificate';
    /** Timer */
    private const TimerKeepAlive = 'KeepAlive';
    /** Attribute */
    private const AttributeCapability = 'Capas';
    private const AttributeFirmware = 'Firmware';
    /** Statusvariablen */
    private const VariableFirmware = 'Firmware';
    private const VariableModule = 'Modul';
    /** Status: keine Verbindung (Adresse, Port oder Protokoll falsch) */
    private const StatusNoConnection = IS_EBASE + 1;
    /** Status: Gerät lehnt die Anmeldung ab (Ergebnis 0x00 der Registrierung) */
    private const StatusLoginFailed = IS_EBASE + 2;
    /** Status: Gerät trennt die Verbindung während der Anmeldung (typisch beim HTTP-/HTTPS-Tunnel) */
    private const StatusLoginClosed = IS_EBASE + 3;
    /** Status: Anmeldung nur mit geringerem Level als für den Standardbenutzer erwartet */
    private const StatusLoginLevel = IS_EBASE + 4;
    /** Meldung je Fehlerstatus */
    private const StatusMessages = [
        self::StatusNoConnection => 'No connection. Please check address, port and protocol.',
        self::StatusLoginFailed  => 'Login failed. Please check user and password.',
        self::StatusLoginClosed  => 'The device closed the connection during login. Please check user and password.',
        self::StatusLoginLevel   => 'Logged in with reduced rights only. Please check the password.'
    ];
    /**
     * Erwartetes Level der Standardbenutzer nach der Registrierung (CONF_PASSWORD: 1 = user, 2 = service, 3 = live).
     * Live geprüft: service = 2. Ein falscher Benutzer erhielt Level 1, das Gerät stuft ohne Passwort für „user“ still herunter.
     */
    private const LoginLevels = ['user' => 1, 'service' => 2, 'live' => 3];
    /** Semaphore der Sendewarteschlange */
    private const LockReply = 'ReplyRCPData';

    /** Meldungen, die der Splitter beim Gerät abonniert */
    private const RCPTags = [
        RCPTag::TAG_CLIENT_TIMEOUT_WARNING,
        RCPTag::TAG_CLIENT_UNREGISTER,
        RCPTag::TAG_CLIENT_REGISTRATION,
        RCPTag::TAG_VIPROC_ALARM,
        RCPTag::TAG_VIDEO_ALARM_STATE,
        RCPTag::TAG_INPUT_PIN_STATE,
        RCPTag::TAG_MOTION_ALARM_STATE,
        RCPTag::TAG_RELAY_OUTPUT_STATE,
        RCPTag::TAG_VIRTUAL_ALARM_STATE,
        RCPTag::TAG_MANIPULATION_ALARM_STATE,
        RCPTag::TAG_TRANSFER_TRANSPARENT_DATA,
        RCPTag::TAG_ETH_LINK_STATUS,
        RCPTag::TAG_VIPROC_RE_TASK_NAMES,
        RCPTag::TAG_IVA_COUNTER_VALUES,
        RCPTag::TAG_VCA_TASK_RUNNING_STATE,
        RCPTag::TAG_NIGHT_MODE_STATE,
        RCPTag::TAG_ILLUMINATOR_STATE,
        RCPTag::TAG_PRIVACY_MODE,
        RCPTag::TAG_PIR_ALARM_STATE,
        RCPTag::TAG_AUPROC_ALARM,
        RCPTag::TAG_HD_MGR_REC_STATUS,
        RCPTag::TAG_HD_MGR_REC_STATUS_SECONDARY,
        RCPTag::TAG_HD_MGR_START,
        RCPTag::TAG_HD_MGR_START_SECONDARY,
    ];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString(BVIPProperty::User, 'service');
        $this->RegisterPropertyString(BVIPProperty::Password, '');
        $this->RegisterPropertyInteger(self::PropertyTransport, self::TransportRCP);
        $this->RegisterPropertyInteger(self::PropertyPort, 0);
        $this->RegisterPropertyBoolean(self::PropertyVerifyCertificate, false);
        $this->RegisterTimer(self::TimerKeepAlive, 0, 'IPS_RequestAction($_IPS["TARGET"], "' . self::TimerKeepAlive . '", 0);');
        $this->RegisterAttributeArray(self::AttributeCapability, BVIPCapability::Empty);
        $this->RegisterAttributeString(self::AttributeFirmware, '');
        $this->InitBuffers();
        $this->ParentID = 0;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        // ParentID wird hier bewusst nicht zurückgesetzt: RegisterParent meldet sich damit beim bisherigen Parent ab.
        $this->InitBuffers();
        parent::ApplyChanges();

        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        $this->RegisterParent();
        if ($this->ParentID > 0) {
            // GetConfigurationForParent sperrt die Werte nur in der Konsole, gesetzt werden sie hier (wie im Kodi-Splitter).
            $this->WriteParentConfig();
            IPS_ApplyChanges($this->ParentID);
        }
    }

    /**
     * Interne Funktion des SDK.
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        $this->IOMessageSink($TimeStamp, $SenderID, $Message, $Data);
        if ($Message == IPS_KERNELSTARTED) {
            $this->RegisterParent();
        }
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($this->IORequestAction($Ident, $Value)) {
            return;
        }
        switch ($Ident) {
            case 'FormTransport':
                // Zertifikatsprüfung ist nur bei HTTPS sinnvoll
                $this->UpdateFormField(self::PropertyVerifyCertificate, 'visible', (int) $Value == self::TransportHTTPS);
                return;
            case self::TimerKeepAlive:
                $this->KeepAlive();
                return;
        }
        echo $this->Translate('Invalid Ident') . PHP_EOL;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $IOId = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        // Erste Zeile: Button zum Öffnen der I/O-Instanz
        $Form['elements'][0]['items'][0]['objectID'] = $IOId;
        $Form['elements'][0]['items'][0]['enabled'] = ($IOId > 0);
        // Zweite Zeile: Zertifikat prüfen nur bei HTTPS
        $Form['elements'][1]['items'][2]['visible'] = ($this->ReadPropertyInteger(self::PropertyTransport) == self::TransportHTTPS);
        return json_encode($Form);
    }

    /**
     * Kompatible Parents für die Konsole: ein eigener Client Socket.
     */
    public function GetCompatibleParents(): string
    {
        return json_encode(['type' => 'require', 'moduleIDs' => [BVIPGUID::ClientSocket]]);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForParent(): string
    {
        $Transport = $this->ReadPropertyInteger(self::PropertyTransport);
        if (!array_key_exists($Transport, self::DefaultPorts)) {
            $Transport = self::TransportRCP;
        }
        $Port = $this->ReadPropertyInteger(self::PropertyPort);
        if (($Port < 1) || ($Port > 65535)) {
            $Port = self::DefaultPorts[$Transport];
        }
        $UseSSL = ($Transport == self::TransportHTTPS);
        $Config = [
            'Port'   => $Port,
            'UseSSL' => $UseSSL
        ];
        if ($UseSSL) {
            // Bosch-Geräte nutzen Zertifikate der 'Bosch ST Root CA', die in keinem öffentlichen Zertifikatsspeicher liegt.
            // Daher ist die Prüfung standardmäßig aus und kann vom Nutzer aktiviert werden.
            $Verify = $this->ReadPropertyBoolean(self::PropertyVerifyCertificate);
            $Config['VerifyPeer'] = $Verify;
            $Config['VerifyHost'] = $Verify;
        }
        return json_encode($Config);
    }

    /**
     * Liest Firmware, Modul-Slot und Fähigkeiten des Geräts neu ein (Instanz-Funktion BVIP_RefreshCapability).
     */
    public function RefreshCapability(): bool
    {
        if (!$this->HasActiveParent()) {
            echo $this->Translate('Instance has no active parent.') . PHP_EOL;
            return false;
        }
        $Result = $this->ReadDeviceFirmware();
        $this->ReadModuleSlot();
        return $this->ReadDeviceCapability() && $Result;
    }

    /**
     * Interne Funktion des SDK. Nimmt Anfragen der Kinder entgegen.
     *
     * @param string $JSONString RCPData als JSON oder eine Methodenanfrage {"Method": "..."}.
     *
     * @return string Antwort als JSON, leer bei Fehler.
     */
    public function ForwardData(string $JSONString): string
    {
        $Data = json_decode($JSONString, true);
        if (is_array($Data) && array_key_exists('Method', $Data)) {
            // Nur freigegebene Methoden ausführen
            switch ($Data['Method']) {
                case BVIPSplitterMethod::ReadFirmware:
                    return json_encode($this->ReadAttributeString(self::AttributeFirmware));
                case BVIPSplitterMethod::ReadCapability:
                    return json_encode($this->ReadAttributeArray(self::AttributeCapability));
            }
            $this->SendDebug('ForwardData', 'Method not allowed: ' . (string) $Data['Method'], 0);
            return '';
        }
        $RCPData = new RCPData();
        if (!$RCPData->FromJSONString($JSONString)) {
            return '';
        }
        return $this->Send($RCPData)->ToJSONString(BVIPGUID::ToDevice);
    }

    /**
     * Interne Funktion des SDK. Empfängt den Datenstrom vom Client Socket.
     */
    public function ReceiveData(string $JSONString): string
    {
        $Data = json_decode($JSONString, true);
        $Stream = hex2bin($this->Buffer) . hex2bin((string) $Data['Buffer']);
        while (strlen($Stream) > 0) {
            if ($Stream[0] != chr(0x03)) { // kein Anfang eines RCP-Pakets: verwerfen
                $Stream = '';
                break;
            }
            if (strlen($Stream) < 4) {
                break;
            }
            $Len = (ord($Stream[2]) << 8) | ord($Stream[3]);
            if (strlen($Stream) < $Len) {
                break;
            }
            $Packet = substr($Stream, 4, $Len - 4);
            $Stream = (string) substr($Stream, $Len);
            $this->ProcessPacket($Packet);
        }
        $this->Buffer = bin2hex($Stream);
        return '';
    }

    /**
     * Wird ausgeführt, wenn sich der Status des Client Socket ändert.
     */
    protected function IOChangeState(int $State): void
    {
        if (($State == IS_ACTIVE) && $this->HasActiveParent()) {
            $this->SetStatus(IS_INACTIVE);
            $this->FrameID = 0;
            $this->ClientID = bin2hex(random_bytes(2));
            $this->SessionID = bin2hex(random_bytes(4));
            $this->Buffer = '';
            if ($this->ReadPropertyInteger(self::PropertyTransport) != self::TransportRCP) {
                $this->OpenTunnel();
            }
            $Status = $this->StartConnect();
            if ($Status != IS_ACTIVE) {
                $this->LoginError = $Status;
                $this->SetStatus($Status);
                echo $this->Translate(self::StatusMessages[$Status]) . PHP_EOL;
                return;
            }
            $this->LoginError = 0;
            $this->ReadDeviceFirmware();
            $this->ReadModuleSlot();
            $this->ReadDeviceCapability();
            $this->SetStatus(IS_ACTIVE);
            return;
        }
        // Trennt das Gerät nach einer fehlgeschlagenen Anmeldung die Verbindung, bleibt deren Ursache sichtbar
        $this->SetStatus(($this->LoginError > 0) ? $this->LoginError : IS_INACTIVE);
    }

    protected function RegisterParent(): int
    {
        $IOId = $this->IORegisterParent();
        $this->Host = ($IOId > 0) ? (string) IPS_GetProperty($IOId, 'Host') : '';
        $this->SetSummary(($this->Host == '') ? $this->Translate('none') : $this->Host);
        return $IOId;
    }

    private function InitBuffers(): void
    {
        $this->ReplyRCPData = serialize([]);
        $this->Buffer = '';
        $this->Host = '';
        $this->FrameID = 0;
        $this->ClientID = '0000';
        $this->SessionID = '00000000';
        $this->LoginError = 0;
    }

    /**
     * Verarbeitet ein vollständiges RCP-Paket vom Gerät.
     */
    private function ProcessPacket(string $Packet): void
    {
        $RCPFrame = new RCPFrame($Packet);
        $this->SendDebug('Receive', $RCPFrame, 0);
        $RCPData = new RCPData();
        $RCPData->FromRCPFrame($RCPFrame);
        $this->SendDebug(RCPAction::ToString($RCPFrame->Action), $RCPData, 0);
        switch ($RCPFrame->Action) {
            case RCPAction::RCP_Message:
                if ($RCPFrame->Tag == RCPTag::TAG_CLIENT_TIMEOUT_WARNING) {
                    // Registrierung läuft ab: entkoppelt im Timer erneuern
                    $this->SetTimerInterval(self::TimerKeepAlive, 2);
                    break;
                }
                $this->SendDataToChildren($RCPData->ToJSONString(BVIPGUID::ToDevice));
                break;
            case RCPAction::RCP_Error:
            case RCPAction::RCP_Reply:
                $this->SendQueueUpdate((int) $RCPFrame->Reserved, $RCPData);
                break;
        }
    }

    /**
     * Erneuert die Registrierung beim Gerät.
     */
    private function KeepAlive(): void
    {
        $this->SetTimerInterval(self::TimerKeepAlive, 0);
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CLIENT_REGISTRATION;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            echo $this->Translate('KeepAlive failed') . ': ' . $this->Translate(RCPError::ToString($Reply->Error)) . PHP_EOL;
        }
    }

    /**
     * Liest die Fähigkeiten des Geräts und speichert sie im Attribut.
     */
    private function ReadDeviceCapability(): bool
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CAPABILITY_LIST;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->LogMessage($this->Translate('Device capability are unknown'), KL_ERROR);
            return false;
        }
        $Capabilities = BVIPCapability::Empty;
        $Payload = (string) $Reply->Payload;
        $Pointer = 6;
        $NbrOfSections = unpack('n', substr($Payload, 4, 2))[1];
        for ($Section = 1; $Section <= $NbrOfSections; $Section++) {
            $SectionType = unpack('n', substr($Payload, $Pointer, 2))[1];
            $Len = unpack('n', substr($Payload, $Pointer + 2, 2))[1];
            $NbrOfElements = unpack('n', substr($Payload, $Pointer + 4, 2))[1];
            $SectionData = substr($Payload, $Pointer + 6, $Len - 6);
            switch ($SectionType) {
                case 0x0001: // Video: je 10 Byte Type, Identifier, Compression, InputNo, Resolution
                    $Elements = str_split($SectionData, 10);
                    $Video = [];
                    for ($i = 0; $i < $NbrOfElements; $i++) {
                        $Element = str_split($Elements[$i], 2);
                        $Video[unpack('n', $Element[3])[1]][] = [
                            'Compression' => unpack('n', $Element[2])[1],
                            'Resolution'  => unpack('n', $Element[4])[1]
                        ];
                        switch (unpack('n', $Element[0])[1]) {
                            case 0x0001:
                                $Capabilities['Video']['Encoder'] = $Video;
                                break;
                            case 0x0002:
                                $Capabilities['Video']['Decoder'] = $Video;
                                break;
                            case 0x0003:
                                $Capabilities['Video']['Transcoder'] = $Video;
                                break;
                        }
                    }
                    break;
                case 0x0003: // Serielle Ports
                    $Capabilities['SerialPorts'] = $NbrOfElements;
                    break;
                case 0x0004: // IO: je 4 Byte Type, Identifier
                    $Elements = str_split($SectionData, 4);
                    $IOs = [1 => 0, 2 => 0, 3 => 0];
                    for ($i = 0; $i < $NbrOfElements; $i++) {
                        $Type = unpack('n', substr($Elements[$i], 0, 2))[1];
                        if (array_key_exists($Type, $IOs)) {
                            $IOs[$Type]++;
                        }
                    }
                    $Capabilities['IO'] = ['Input' => $IOs[1], 'Output' => $IOs[2], 'Virtual' => $IOs[3]];
                    break;
            }
            $Pointer += $Len;
        }
        $this->SendDebug('Capability', $Capabilities, 0);
        $this->WriteAttributeArray(self::AttributeCapability, $Capabilities);
        return true;
    }

    /**
     * Liest die Firmware des Geräts.
     */
    private function ReadDeviceFirmware(): bool
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_SOFTWARE_VERSION;
        $RCPData->DataType = RCPDataType::RCP_P_STRING;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->SendDebug('Firmware', RCPError::ToString($Reply->Error), 0);
            return false;
        }
        $Payload = (string) $Reply->Payload;
        $Firmware = substr($Payload, 4, 2) . '.' . substr($Payload, 6, 2) . '.' . substr($Payload, 0, 4);
        $this->RegisterVariableString(self::VariableFirmware, $this->Translate('Firmware'), BVIPPresentation::Text('microchip'));
        $this->SetValueString(self::VariableFirmware, $Firmware);
        $this->WriteAttributeString(self::AttributeFirmware, $Firmware);
        return true;
    }

    /**
     * Liest den Steckplatz des Geräts (nur bei Modulen in einem Rahmen größer 0).
     */
    private function ReadModuleSlot(): void
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CLUSTER_ID;
        $RCPData->DataType = RCPDataType::RCP_T_DWORD;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $Reply = $this->Send($RCPData);
        if (($Reply->Error == RCPError::RCP_ERROR_NO_ERROR) && ((int) $Reply->Payload > 0)) {
            $this->RegisterVariableInteger(self::VariableModule, $this->Translate('Module slot'), BVIPPresentation::Number());
            $this->SetValueInteger(self::VariableModule, (int) $Reply->Payload);
        }
    }

    /**
     * Überträgt die vom Splitter verwalteten Werte (Port, TLS) in den IO.
     * GetConfigurationForParent wird nur von der Konsole genutzt und sperrt diese Felder dort,
     * daher setzt der Splitter sie selbst. IPS_ApplyChanges des IO erfolgt durch den Aufrufer.
     */
    private function WriteParentConfig(): void
    {
        $Wanted = json_decode($this->GetConfigurationForParent(), true);
        foreach ($Wanted as $Key => $Value) {
            if (IPS_GetProperty($this->ParentID, $Key) !== $Value) {
                $this->SendDebug('Gateway', $Key . ' = ' . var_export($Value, true), 0);
                IPS_SetProperty($this->ParentID, $Key, $Value);
            }
        }
    }

    /**
     * Übergibt die Verbindung zum Webserver des Geräts an den RCP+ Server (HTTP- bzw. HTTPS-Tunnel).
     * Das Gerät antwortet darauf nicht, danach folgt sofort der normale RCP+ Datenstrom
     * (RCP Plus Reference, Kap. 1.4, live geprüft über Port 80 und 443).
     */
    private function OpenTunnel(): void
    {
        $this->SendDebug('Tunnel', trim(self::TunnelRequest), 0);
        $this->SendDataToParent(json_encode(['DataID' => BVIPGUID::ToIO, 'Buffer' => bin2hex(self::TunnelRequest)]));
    }

    /**
     * Anmeldung und Registrierung der Meldungen beim Gerät.
     *
     * @return int IS_ACTIVE bei Erfolg, sonst der Fehlerstatus (siehe StatusMessages).
     */
    private function StartConnect(): int
    {
        if ($this->Host === '') {
            return self::StatusNoConnection;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_REG_MD5_RANDOM;
        $RCPData->DataType = RCPDataType::RCP_P_STRING;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            return self::StatusNoConnection;
        }
        // +random_string+++username:password+
        $Random = (string) $Reply->Payload;
        $User = $this->ReadPropertyString(BVIPProperty::User);
        $Pass = $this->ReadPropertyString(BVIPProperty::Password);
        $MD5 = md5('+' . $Random . '+++' . $User . ':' . $Pass . '+');
        // +Username:random_string:response_string+
        $Login = '+' . $User . ':' . $Random . ':' . $MD5 . '+';
        // Passwort und Antwort-Hash nie im Klartext ausgeben (der Hash erlaubt einen Offline-Angriff auf das Passwort)
        $this->SendDebug('Login', '+' . $User . ':' . $Random . ':***+ (password length ' . strlen($Pass) . ')', 0);
        $Tags = '';
        foreach (self::RCPTags as $Tag) {
            $Tags .= pack('n', $Tag);
        }
        $RCPData = new RCPData();
        $RCPData->Payload = "\x01\x00\x00\x00\x01" . chr(strlen($Login)) . pack('n', count(self::RCPTags)) . $Tags . $Login;
        $RCPData->Tag = RCPTag::TAG_CLIENT_REGISTRATION;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            // Keine Antwort: Hat das Gerät die Verbindung getrennt, lag es an der Anmeldung (HTTP-/HTTPS-Tunnel)
            return $this->HasActiveParent() ? self::StatusNoConnection : self::StatusLoginClosed;
        }
        // Antwort: Ergebnis (0x00 fehlgeschlagen, 0x01 erfolgreich), Level, ClientID
        $Payload = (string) $Reply->Payload;
        if (substr($Payload, 0, 1) != "\x01") {
            $this->SendDebug('Login', 'rejected', 0);
            return self::StatusLoginFailed;
        }
        $Level = ord(substr($Payload, 1, 1));
        $this->SendDebug('Login level', $Level, 0);
        $Expected = self::LoginLevels[strtolower($User)] ?? 0;
        if (($Expected > 0) && ($Level != $Expected)) {
            $this->SendDebug('Login', 'level ' . $Level . ' instead of ' . $Expected, 0);
            return self::StatusLoginLevel;
        }
        $this->ClientID = bin2hex(substr($Payload, 2, 2));
        $this->SendDebug('New ClientID', $this->ClientID, 0);
        return IS_ACTIVE;
    }

    /**
     * Versendet ein RCPData an das Gerät und wartet auf die Antwort.
     *
     * @return RCPData Antwort, im Fehlerfall die Anfrage mit gesetztem Error.
     */
    private function Send(RCPData $RCPData): RCPData
    {
        if (!$this->HasActiveParent()) {
            $RCPData->Error = RCPError::RCP_ERROR_CANNOT_SEND;
            return $RCPData;
        }
        // Die Registrierung enthält den Antwort-Hash des Logins, sie wird nur maskiert ausgegeben.
        $IsLogin = ($RCPData->Tag == RCPTag::TAG_CLIENT_REGISTRATION) && ($RCPData->RW == RCPReadWrite::RCP_DO_WRITE);
        $this->SendDebug('Send', $IsLogin ? 'TAG_CLIENT_REGISTRATION (login data masked)' : $RCPData, 0);
        $RCPFrame = new RCPFrame($RCPData);
        $RCPFrame->ClientID = hex2bin($this->ClientID);
        // BICOM-Befehle lehnt das Gerät mit einer fremden Session-ID ab (RCP_ERROR_INVALID_SESSION_ID, live geprüft),
        // mit Session-ID 0 werden sie angenommen (wie im CGI-Beispiel der Doku).
        $RCPFrame->SessionID = ($RCPData->Tag == RCPTag::TAG_BICOM_COMMAND) ? "\x00\x00\x00\x00" : hex2bin($this->SessionID);
        if (!$this->SendQueuePush($RCPFrame)) {
            $RCPData->Error = RCPError::RCP_ERROR_SEND_ERROR;
            return $RCPData;
        }
        if (!$IsLogin) {
            $this->SendDebug('Send', $RCPFrame, 0);
        }
        $this->SendDataToParent($RCPFrame->ToJSONStringForIO());
        $Reply = $this->WaitForResponse((int) $RCPFrame->Reserved);
        if ($Reply === null) {
            $RCPData->Error = RCPError::RCP_ERROR_REPLY_TIMEOUT;
            $Reply = $RCPData;
        }
        $this->SendDebug('Response', $Reply, 0);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->SendDebug('Error', $this->Translate(RCPError::ToString($Reply->Error)), 0);
        }
        return $Reply;
    }

    /**
     * Wartet bis zu 5 Sekunden auf die Antwort zur FrameID.
     */
    private function WaitForResponse(int $FrameID): ?RCPData
    {
        for ($i = 0; $i < 500; $i++) {
            $Queue = unserialize($this->ReplyRCPData);
            if (!array_key_exists($FrameID, $Queue)) {
                return null;
            }
            if ($Queue[$FrameID] !== null) {
                $this->SendQueueRemove($FrameID);
                $Reply = new RCPData();
                $Reply->FromJSONString($Queue[$FrameID]);
                return $Reply;
            }
            usleep(10000);
        }
        $this->SendQueueRemove($FrameID);
        return null;
    }

    /**
     * Vergibt die FrameID und trägt die Anfrage in die Warteschlange ein.
     */
    private function SendQueuePush(RCPFrame $RCPFrame): bool
    {
        if (!$this->lock(self::LockReply)) {
            $this->SendDebug('SendQueue', 'locked', 0);
            return false;
        }
        $Queue = unserialize($this->ReplyRCPData);
        $FrameID = ($this->FrameID + 1) % 256;
        $this->FrameID = $FrameID;
        $RCPFrame->Reserved = $FrameID;
        $Queue[$FrameID] = null;
        $this->ReplyRCPData = serialize($Queue);
        $this->unlock(self::LockReply);
        return true;
    }

    /**
     * Trägt eine Antwort in die Warteschlange ein (als JSON, da Antworten binäre Daten enthalten können).
     */
    private function SendQueueUpdate(int $FrameID, RCPData $RCPData): bool
    {
        if (!$this->lock(self::LockReply)) {
            return false;
        }
        $Queue = unserialize($this->ReplyRCPData);
        $Found = array_key_exists($FrameID, $Queue);
        if ($Found) {
            $Queue[$FrameID] = $RCPData->ToJSONString(BVIPGUID::ToDevice);
            $this->ReplyRCPData = serialize($Queue);
        }
        $this->unlock(self::LockReply);
        return $Found;
    }

    /**
     * Entfernt einen Eintrag aus der Warteschlange.
     */
    private function SendQueueRemove(int $FrameID): void
    {
        if (!$this->lock(self::LockReply)) {
            return;
        }
        $Queue = unserialize($this->ReplyRCPData);
        unset($Queue[$FrameID]);
        $this->ReplyRCPData = serialize($Queue);
        $this->unlock(self::LockReply);
    }
}

/* @} */
