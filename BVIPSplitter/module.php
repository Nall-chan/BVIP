<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPTraits.php';  // diverse Klassen
eval('namespace BVIPSplitter {?>' . file_get_contents(__DIR__ . '/../libs/helper/AttributeArrayHelper.php') . '}');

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
 * BVIPSplitter Klasse für die Kommunikation mit dem BVIP Device.
 * Erweitert IPSModule.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.1
 *
 * @example <b>Ohne</b>
 *
 * @property array $ReplyRCPData Enthält die versendeten Befehle und speichert die Antworten.
 * @property string $Buffer EmpfangsBuffer
 * @property string $Host Adresse des BVIP (aus IO-Parent ausgelesen)
 * @property int $ParentID Die InstanzeID des IO-Parent
 * @property int $FrameID
 * @property string $ClientID
 * @property string $SessionID
 */
class BVIPSplitter extends IPSModule
{
    use \bvip\VariableHelper,
        \bvip\DebugHelper,
        \bvip\BufferHelper,
        \bvip\InstanceStatus,
        \bvip\Semaphore,
        \bvip\UTF8Coder,
        \BVIPSplitter\AttributeArrayHelper {
            \bvip\InstanceStatus::MessageSink as IOMessageSink; // MessageSink gibt es sowohl hier in der Klasse, als auch im Trait InstanceStatus. Hier wird für die Methode im Trait ein Alias benannt.
            \bvip\InstanceStatus::RegisterParent as IORegisterParent;
            \bvip\InstanceStatus::RequestAction as IORequestAction;
        }
    /** Übertragungsweg: RCP+ direkt über TCP-Port 1756 */
    public const TransportRCP = 0;
    /** Übertragungsweg: RCP+ über den HTTP-Tunnel (Webserver des Geräts) */
    public const TransportHTTP = 1;
    /** Übertragungsweg: RCP+ über den HTTP-Tunnel mit TLS */
    public const TransportHTTPS = 2;
    /** Standardport je Übertragungsweg */
    public const DefaultPorts = [
        self::TransportRCP   => 1756,
        self::TransportHTTP  => 80,
        self::TransportHTTPS => 443
    ];
    /** Anforderung, mit der der Webserver die Verbindung an den RCP+ Server übergibt (RCP Plus Reference, Kap. 1.4) */
    public const TunnelRequest = "GET /rcp_tunnel HTTP/1.0\r\n\r\n";

    const RCPTags = [
        RCPTag::TAG_CLIENT_TIMEOUT_WARNING,
        RCPTag::TAG_CLIENT_UNREGISTER,
        RCPTag::TAG_CLIENT_REGISTRATION,
        RCPTag::TAG_VIPROC_ALARM, // OK
        RCPTag::TAG_VIDEO_ALARM_STATE, // OK
        RCPTag::TAG_INPUT_PIN_STATE, // OK
        RCPTag::TAG_MOTION_ALARM_STATE, // OK
        RCPTag::TAG_RELAY_OUTPUT_STATE, // OK
        RCPTag::TAG_VIRTUAL_ALARM_STATE, // OK
        RCPTag::TAG_MANIPULATION_ALARM_STATE,
        RCPTag::TAG_TRANSFER_TRANSPARENT_DATA, // OK
        RCPTag::TAG_ETH_LINK_STATUS,
    ];

    /**
     * Interne Funktion des SDK.
     */
    public function Create()
    {
        parent::Create();
        $this->RequireParent('{3CFF0FD9-E306-41DB-9B5A-9D06D38576C3}');
        $this->RegisterPropertyString('User', 'service');
        $this->RegisterPropertyString('Password', '');
        $this->RegisterPropertyInteger('Transport', self::TransportRCP);
        $this->RegisterPropertyInteger('Port', 0);
        $this->RegisterPropertyBoolean('VerifyCertificate', false);
        $this->RegisterTimer('KeepAlive', 0, 'BVIP_KeepAlive($_IPS["TARGET"]);');
        $this->ReplyRCPData = [];
        $this->Buffer = '';
        $this->Host = '';
        $this->ParentID = 0;
        $this->FrameID = 0;
        $Capabilities = ['Video' => ['Encoder' => [], 'Decoder' => [], 'Transcoder' => []], 'SerialPorts' => 0, 'IO' => ['Input' => 0, 'Output' => 0, 'Virtual' => 0]];
        $this->RegisterAttributeArray('Capas', $Capabilities);
        $this->RegisterAttributeString('Firmware', '');
        $this->ClientID = random_bytes(2);
        $this->SessionID = random_bytes(4);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges()
    {
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        $this->ReplyRCPData = [];
        $this->Buffer = '';
        $this->Host = '';
        $this->ParentID = 0;

        parent::ApplyChanges();

        // Wenn Kernel nicht bereit, dann warten... KR_READY kommt ja gleich
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }

        // Config prüfen
        $this->RegisterParent();

        // Wenn Parent aktiv, dann Anmeldung an der Hardware bzw. Datenabgleich starten
        if ($this->ParentID > 0) {
            // GetConfigurationForParent sperrt die Werte nur in der Konsole, gesetzt werden sie hier (wie im Kodi-Splitter).
            $this->WriteParentConfig();
            IPS_ApplyChanges($this->ParentID);
        }
    }

    /**
     * Interne Funktion des SDK.
     */
    public function MessageSink($TimeStamp, $SenderID, $Message, $Data)
    {
        $this->IOMessageSink($TimeStamp, $SenderID, $Message, $Data);

        switch ($Message) {
            case IPS_KERNELSTARTED:
                $this->KernelReady();
                break;
        }
    }

    public function RequestAction($Ident, $Value)
    {
        if ($this->IORequestAction($Ident, $Value)) {
            return true;
        }
        if ($Ident == 'FormTransport') {
            // Zertifikatsprüfung ist nur bei HTTPS sinnvoll
            $this->UpdateFormField('VerifyCertificate', 'visible', (int) $Value == self::TransportHTTPS);
            return true;
        }
        return false;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm()
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $IOId = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        // Erste Zeile: Button zum Öffnen der I/O-Instanz
        $Form['elements'][0]['items'][0]['objectID'] = $IOId;
        $Form['elements'][0]['items'][0]['enabled'] = ($IOId > 0);
        // Zweite Zeile: Zertifikat prüfen nur bei HTTPS
        $Form['elements'][1]['items'][2]['visible'] = ($this->ReadPropertyInteger('Transport') == self::TransportHTTPS);
        return json_encode($Form);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForParent()
    {
        $Transport = $this->ReadPropertyInteger('Transport');
        if (!array_key_exists($Transport, self::DefaultPorts)) {
            $Transport = self::TransportRCP;
        }
        $Port = $this->ReadPropertyInteger('Port');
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
            $Verify = $this->ReadPropertyBoolean('VerifyCertificate');
            $Config['VerifyPeer'] = $Verify;
            $Config['VerifyHost'] = $Verify;
        }
        return json_encode($Config);
    }

    public function RefreshCapability()
    {
        if (!$this->HasActiveParent()) {
            return false;
        }
        $this->GetFirmware();
        $this->GetModulSlot();
        $this->GetCapability();
    }

    public function KeepAlive()
    {
        $this->SetTimerInterval('KeepAlive', 0);
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CLIENT_REGISTRATION;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = 0;
        $RCPReplyData = $this->Send($RCPData);
        if ($RCPReplyData->Error != RCPError::RCP_ERROR_NO_ERROR) {
            trigger_error($this->InstanceID . ':' . $this->Translate(RCPError::ToString($RCPReplyData->Error)), E_USER_NOTICE);
        }
    }

    //################# DATAPOINTS DEVICE

    /**
     * Interne Funktion des SDK. Nimmt Daten von Children entgegen und sendet Diese weiter.
     *
     * @param string $JSONString Ein RCPData-Objekt welches als JSONString kodiert ist.
     * @result RCPData|bool
     */
    public function ForwardData($JSONString)
    {
        $RCPData = new RCPData();
        $isRCPData = $RCPData->FromJSONString($JSONString);
        if ($isRCPData === true) {
            $this->DecodeUTF8($RCPData);
            $ret = $this->Send($RCPData);
            if (!is_null($ret)) {
                // Rückgabewerte müssen gültiges UTF-8 sein, binäre Payloads (z. B. BICOM) daher kodieren
                $this->EncodeUTF8($ret);
                return serialize($ret);
            }

            return false;
        } else {
            return serialize($this->{$isRCPData}());
        }
        return false;
    }

    //################# DATAPOINTS PARENT

    /**
     * Empfängt Daten vom Parent.
     *
     * @param string $JSONString Das empfangene JSON-kodierte Objekt vom Parent.
     * @result bool True wenn Daten verarbeitet wurden, sonst false.
     */
    public function ReceiveData($JSONString)
    {
        $data = json_decode($JSONString);

        // Datenstrom zusammenfügen
        $Head = $this->Buffer;
        $Data = utf8_decode($data->Buffer);
        if (($Head == '') && ($Data[0] != chr(0x03))) { // Müll
            return;
        }
        $Data = $Head . $Data;
        while (true) {
            if ($Data[0] != chr(0x03)) { // Müll
                $this->Buffer = '';

                return;
            }

            $len = (ord($Data[2]) << 8) | (ord($Data[3]));
            if (strlen($Data) < $len) {
                $this->Buffer = $Data;

                return;
            }

            // Stream in einzelne Pakete schneiden
            $Packet = substr($Data, 4, $len - 4);
            // Rest vom Stream wieder in den EmpfangsBuffer schieben
            $Data = substr($Data, $len);

            // Paket verarbeiten
            $RCPFrame = new RCPFrame($Packet);
            $this->SendDebug('Receive', $RCPFrame, 0);
            $RCPData = new RCPData();
            $RCPData->FromRCPFrame($RCPFrame);
            $this->SendDebug(RCPAction::ToString($RCPFrame->Action), $RCPData, 0);

            switch ($RCPFrame->Action) {
                case RCPAction::RCP_Message:
                    if ($RCPFrame->Tag == RCPTag::TAG_CLIENT_TIMEOUT_WARNING) {
                        $this->SetTimerInterval('KeepAlive', 2);
                        break;
                    }
                    $this->SendDataToDevice($RCPData);
                    break;
                case RCPAction::RCP_Error:
                case RCPAction::RCP_Reply:
                    $this->SendQueueUpdate($RCPFrame->Reserved, $RCPData);
                    break;
                case RCPAction::RCP_Request:
                    // FEHLER ?!
                    break;
            }
            if (strlen($Data) == 0) {
                $this->Buffer = '';
                break;
            }
        }
    }

    /**
     * Wird ausgeführt wenn der Kernel hochgefahren wurde.
     */
    protected function KernelReady()
    {
        $this->RegisterParent();
    }

    protected function RegisterParent()
    {
        $IOId = $this->IORegisterParent();
        if ($IOId > 0) {
            $this->Host = IPS_GetProperty($this->ParentID, 'Host');
            $this->SetSummary(IPS_GetProperty($IOId, 'Host'));
            return;
        }
        $this->Host = '';
        $this->SetSummary(('none'));
    }

    /**
     * Wird ausgeführt wenn sich der Status vom Parent ändert.
     */
    protected function IOChangeState($State)
    {
        if ($State == IS_ACTIVE) {
            if ($this->HasActiveParent()) {
                $this->SetStatus(IS_INACTIVE);
                $this->FrameID = 0;
                $this->ClientID = random_bytes(2);
                $this->SessionID = random_bytes(4);
                $this->Buffer = '';
                if ($this->ReadPropertyInteger('Transport') != self::TransportRCP) {
                    $this->OpenTunnel();
                }
                if ($this->StartConnect() !== true) {
                    $this->SetStatus(IS_EBASE + 2);
                    echo $this->Translate('Could not login.');
                    $this->LogMessage($this->Translate('Could not login.'), KL_ERROR);
                    return;
                }
                $this->RefreshCapability();
                $this->SetStatus(IS_ACTIVE);
                return;
            }
        }
        $this->SetStatus(IS_INACTIVE); // Setzen wir uns auf inactive, weil wir vorher eventuell im Fehlerzustand waren.
    }

    protected function GetCapability()
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CAPABILITY_LIST;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        /* @var $RCPReplyData RCPData */
        $RCPReplyData = @$this->Send($RCPData);
        $Capabilities = ['Video' => ['Encoder' => [], 'Decoder' => [], 'Transcoder' => []], 'SerialPorts' => 0, 'IO' => ['Input' => 0, 'Output' => 0, 'Virtual' => 0]];
        if ($RCPReplyData->Error == RCPError::RCP_ERROR_NO_ERROR) {
            $i = 0;
            $pointer = 6;
            $NbrOfSections = unpack('n', substr($RCPReplyData->Payload, 4, 2))[1];
            for ($Section = 1; $Section <= $NbrOfSections; $Section++) {
                $len = unpack('n', substr($RCPReplyData->Payload, $pointer + 2, 2))[1];
                $SectionTyp = unpack('n', substr($RCPReplyData->Payload, $pointer, 2))[1];
                $NbrOfSectionElements = unpack('n', substr($RCPReplyData->Payload, $pointer + 4, 2))[1];
                $FullSectionData = substr($RCPReplyData->Payload, $pointer + 6, $len - 6);
                switch ($SectionTyp) {
                    case 0x0001: // Video - 10
                        $ElementsData = str_split($FullSectionData, 10);
                        $Video = [];
                        for ($i = 1; $i <= $NbrOfSectionElements; $i++) {
                            /*
                              Type        2 Bytes
                              Identifier  2 Bytes
                              Compression 2 Bytes
                              InputNo     2 Bytes
                              Resolution  2 Bytes
                             */
                            $ElementData = str_split($ElementsData[$i - 1], 2);
                            $Video[unpack('n', $ElementData[3])[1]][] = [
                                'Compression' => unpack('n', $ElementData[2])[1],
                                'Resolution'  => unpack('n', $ElementData[4])[1]
                            ];
                            $Typ = unpack('n', $ElementData[0])[1];
                            switch ($Typ) {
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
                    case 0x0003: // Serial - 4
                        $Capabilities['SerialPorts'] = $NbrOfSectionElements;
                        break;
                    case 0x0004: // IO - 4
                        $ElementsData = str_split($FullSectionData, 4);
                        $IOs = [1 => 0, 2 => 0, 3 => 0];
                        for ($i = 1; $i <= $NbrOfSectionElements; $i++) {
                            /*
                              Type        2 Bytes
                              Identifier  2 Bytes
                             */
                            $ElementData = str_split($ElementsData[$i - 1], 2);
                            $IOs[unpack('n', $ElementData[0])[1]]++;
                        }
                        $Capabilities['IO'] = ['Input' => $IOs[1], 'Output' => $IOs[2], 'Virtual' => $IOs[3]];
                        break;
                }
                $pointer = $pointer + $len;
            }

            $this->LogMessage($this->Translate('Device capability read successfully'), KL_NOTIFY);
            $this->WriteAttributeArray('Capas', $Capabilities);
        } else {
            $this->LogMessage($this->Translate('Device capability are unknown'), KL_ERROR);
        }
    }

    protected function ReadCapability()
    {
        return $this->ReadAttributeArray('Capas');
    }

    protected function GetFirmware()
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_SOFTWARE_VERSION;
        $RCPData->DataType = RCPDataType::RCP_P_STRING;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = 0;
        $RCPReplyData = $this->Send($RCPData);
        if ($RCPReplyData->Error == RCPError::RCP_ERROR_NO_ERROR) {
            $this->RegisterVariableString('Firmware', 'Firmware');
            $Firmware = substr($RCPReplyData->Payload, 4, 2) . '.' . substr($RCPReplyData->Payload, 6, 2) . '.' . substr($RCPReplyData->Payload, 0, 4);
            $this->SetValueString('Firmware', $Firmware);
            $this->WriteAttributeString('Firmware', $Firmware);
            $this->LogMessage('Device Firmware ' . $Firmware, KL_NOTIFY);
        } else {
            trigger_error($this->InstanceID . ':' . $this->Translate(RCPError::ToString($RCPReplyData->Error)), E_USER_NOTICE);
        }
    }

    protected function ReadFirmware()
    {
        return $this->ReadAttributeString('Firmware');
    }

    protected function GetModulSlot()
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_CLUSTER_ID;
        $RCPData->DataType = RCPDataType::RCP_T_DWORD;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $RCPData->Num = 0;
        $RCPReplyData = $this->Send($RCPData);
        if ($RCPReplyData->Error == RCPError::RCP_ERROR_NO_ERROR) {
            if ($RCPReplyData->Payload > 0) {
                $this->RegisterVariableInteger('Modul', 'Modul');
                $this->SetValueInteger('Modul', $RCPReplyData->Payload);
                $this->LogMessage('Device Modul ' . $RCPReplyData->Payload, KL_NOTIFY);
            }
        } else {
            trigger_error($this->InstanceID . ':' . $this->Translate(RCPError::ToString($RCPReplyData->Error)), E_USER_NOTICE);
        }
    }

    /**
     * Versendet ein RCPData-Objekt und empfängt die Antwort.
     *
     * @param RCPData $RCPData Das Objekt welches versendet werden soll.
     *
     * @return RCPData Enthält die Antwort auf das Versendete Objekt oder NULL im Fehlerfall.
     */
    protected function Send(RCPData $RCPData)
    {
        if (!$this->HasActiveParent()) {
            $ReplyRCPData = $RCPData;
            $ReplyRCPData->Error = RCPError::RCP_ERROR_CANNOT_SEND;
        } else {
            // Die Registrierung enthält den Antwort-Hash des Logins, sie wird nur maskiert ausgegeben.
            $IsLogin = ($RCPData->Tag == RCPTag::TAG_CLIENT_REGISTRATION) && ($RCPData->RW == RCPReadWrite::RCP_DO_WRITE);
            $this->SendDebug('Send', $IsLogin ? 'TAG_CLIENT_REGISTRATION (login data masked)' : $RCPData, 0);
            $RCPFrame = new RCPFrame($RCPData);
            $RCPFrame->ClientID = $this->ClientID;
            // BICOM-Befehle lehnt das Gerät mit einer fremden Session-ID ab (RCP_ERROR_INVALID_SESSION_ID, live geprüft),
            // mit Session-ID 0 werden sie angenommen (wie im CGI-Beispiel der Doku).
            $RCPFrame->SessionID = ($RCPData->Tag == RCPTag::TAG_BICOM_COMMAND) ? "\x00\x00\x00\x00" : $this->SessionID;
            $this->SendQueuePush($RCPFrame);
            if (!$IsLogin) {
                $this->SendDebug('Send', $RCPFrame, 0);
            }
            $this->SendDataToParent($RCPFrame->ToJSONStringForIO());
            /* @var $ReplyRCPData RCPData */
            $ReplyRCPData = $this->WaitForResponse($RCPFrame->Reserved);

            if ($ReplyRCPData === false) {
                $ReplyRCPData = $RCPData;
                $ReplyRCPData->Error = RCPError::RCP_ERROR_REPLY_TIMEOUT;
            }
            $this->SendDebug('Response', $ReplyRCPData, 0);
        }
        if ($ReplyRCPData->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->SendDebug('Error', $this->Translate(RCPError::ToString($ReplyRCPData->Error)), 0);
        }
        return $ReplyRCPData;
    }

    /**
     * Sendet RCPData an die Children.
     *
     * @param RCPData $RCPData Ein RCPData-Objekt.
     */
    private function SendDataToDevice(RCPData $RCPData)
    {
        $this->EncodeUTF8($RCPData);
        $Data = json_encode($RCPData);
        //$this->SendDebug('IPS_SendDataToChildren', $Data, 0);
        $this->SendDataToChildren($Data);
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
    private function OpenTunnel()
    {
        $this->SendDebug('Tunnel', trim(self::TunnelRequest), 0);
        $SendData = [
            'DataID' => '{79827379-F36E-4ADA-8A95-5F8D1DC92FA9}',
            'Buffer' => utf8_encode(self::TunnelRequest)
        ];
        $this->SendDataToParent(json_encode($SendData));
    }

    private function StartConnect()
    {
        if ($this->Host === '') {
            return false;
        }
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_REG_MD5_RANDOM;
        $RCPData->DataType = RCPDataType::RCP_P_STRING;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $ReplyRCPData = $this->Send($RCPData);
        if ($ReplyRCPData->Error != RCPError::RCP_ERROR_NO_ERROR) {
            return false;
        }
        // Login & Registration
        $rand = $ReplyRCPData->Payload;
        $User = $this->ReadPropertyString('User');
        $Pass = $this->ReadPropertyString('Password');
        //$Login = "+" . $User . ":" . $Pass . "+";
        // +random_string+++username:password+
        $Login = '+' . $rand . '+++' . $User . ':' . $Pass . '+';
        $md5 = md5($Login);
        // +Username:random_string:response_string+
        $Login = '+' . $User . ':' . $rand . ':' . $md5 . '+';
        // Passwort und Antwort-Hash nie im Klartext ausgeben (der Hash erlaubt einen Offline-Angriff auf das Passwort)
        $this->SendDebug('Login', '+' . $User . ':' . $rand . ':***+ (password length ' . strlen($Pass) . ')', 0);
        $payload_header = chr(0x01) . chr(0x00) . chr(0x00) . chr(0x00) .
                chr(0x01) . chr(strlen($Login));
        $payload_tags = '';
        $payload_tag_num = pack('n', count(self::RCPTags));

        foreach (self::RCPTags as $tag) {
            $payload_tags .= pack('n', $tag);
        }
        $RCPData = new RCPData();
        $RCPData->Payload = $payload_header . $payload_tag_num . $payload_tags . $Login;
        $RCPData->Tag = RCPTag::TAG_CLIENT_REGISTRATION;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $ReplyRCPData = $this->Send($RCPData);
        if ($ReplyRCPData->Error != RCPError::RCP_ERROR_NO_ERROR) {
            return false;
        }

        if ($ReplyRCPData->Payload[0] != chr(0x01)) {
            return false;
        }

        $this->ClientID = substr($ReplyRCPData->Payload, 2, 2);
        $this->SendDebug('NEW CLIENTID', $this->ClientID, 1);
        return true;
    }

    /**
     * Wartet auf eine Antwort einer Anfrage an den LMS.
     *
     * @param int $FrameID
     * @result RCPData
     */
    private function WaitForResponse(int $FrameID)
    {
        for ($i = 0; $i < 500; $i++) {
            $Buffer = $this->ReplyRCPData;
            if (!array_key_exists($FrameID, $Buffer)) {
                return false;
            }
            if (!is_null($Buffer[$FrameID])) {
                $this->SendQueueRemove($FrameID);

                return $Buffer[$FrameID];
            }
            usleep(10000);
        }
        $this->SendQueueRemove($FrameID);

        return false;
    }

    //################# SENDQUEUE

    /**
     * Fügt eine Anfrage in die SendQueue ein.
     *
     * @param RCPFrame $RCPFrame Das versendete RCPData Objekt.
     */
    private function SendQueuePush(RCPFrame &$RCPFrame)
    {
        if (!$this->lock('ReplyRCPData')) {
            throw new Exception($this->Translate('ReplyRCPData is locked'), E_USER_NOTICE);
        }
        $data = $this->ReplyRCPData;
        $FrameID = $this->FrameID;
        $FrameID++;
        if ($FrameID == 256) {
            $FrameID = 0;
        }
        $this->FrameID = $FrameID;
        $RCPFrame->Reserved = $FrameID;
        $data[$FrameID] = null;
        $this->ReplyRCPData = $data;
        $this->unlock('ReplyRCPData');
    }

    /**
     * Fügt eine Antwort in die SendQueue ein.
     *
     * @param RCPFrame $RCPFrame Das empfangene RCPFrame Objekt.
     *
     * @return bool True wenn Anfrage zur Antwort gefunden wurde, sonst false.
     */
    private function SendQueueUpdate(int $Frame, RCPData $RCPData)
    {
        if (!$this->lock('ReplyRCPData')) {
            throw new Exception($this->Translate('ReplyRCPData is locked'), E_USER_NOTICE);
        }
        $data = $this->ReplyRCPData;
        if (array_key_exists($Frame, $data)) {
            $data[$Frame] = $RCPData;
            $this->ReplyRCPData = $data;
            $this->unlock('ReplyRCPData');

            return true;
        }
        $this->unlock('ReplyRCPData');

        return false;
    }

    /**
     * Löscht einen Eintrag aus der SendQueue.
     *
     * @param int $Index Der Index des zu löschenden Eintrags.
     */
    private function SendQueueRemove(int $Index)
    {
        if (!$this->lock('ReplyRCPData')) {
            throw new Exception($this->Translate('ReplyRCPData is locked'), E_USER_NOTICE);
        }
        $data = $this->ReplyRCPData;
        unset($data[$Index]);
        $this->ReplyRCPData = $data;
        $this->unlock('ReplyRCPData');
    }
}

/* @} */
