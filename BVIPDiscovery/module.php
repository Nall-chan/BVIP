<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPTraits.php';  // diverse Klassen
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
 * BVIPDiscovery sucht BVIP-Geräte per UDP-Broadcast und legt je Gerät die Kette
 * Konfigurator → Splitter → Client Socket an. Welche Protokolle (RCP+, HTTP, HTTPS) möglich sind,
 * ergibt sich aus den vom Gerät gemeldeten Ports und einer Erreichbarkeitsprüfung.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 *
 * @version       3.1
 *
 * @example <b>Ohne</b>
 *
 */
class BVIPDiscovery extends IPSModule
{
    use \bvip\DebugHelper;
    use \bvip\BufferHelper;

    public const ModuleConfigurator = '{F9C6AC71-533B-4F93-8C9C-B348FAA336D2}';
    public const ModuleSplitter = '{58E3A4FB-61F2-4C30-8563-859722F6522D}';
    public const ModuleClientSocket = '{3CFF0FD9-E306-41DB-9B5A-9D06D38576C3}';

    /**
     * Protokolle wie im Splitter (Property Transport): Feld der Scan-Antwort, Standardport, Bezeichnung.
     */
    public const Protocols = [
        0 => ['Field' => 'RCPPort', 'Default' => 1756, 'Caption' => 'RCP+'],
        1 => ['Field' => 'HTTPPort', 'Default' => 80, 'Caption' => 'HTTP'],
        2 => ['Field' => 'HTTPSPort', 'Default' => 443, 'Caption' => 'HTTPS']
    ];

    /** Zeit in Sekunden für die Erreichbarkeitsprüfung je Port */
    private const PortCheckTimeout = 0.5;

    /**
     * Interne Funktion des SDK.
     */
    public function Create()
    {
        parent::Create();
        $this->RegisterPropertyString('User', 'service');
        $this->RegisterPropertyString('Password', '');
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges()
    {
        parent::ApplyChanges();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm()
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Configurators = $this->GetExistingConfigurators();
        $this->SendDebug('Existing', $Configurators, 0);
        $Values = [];
        foreach ($this->DiscoverDevices() as $Device) {
            $Host = $Device['unitIPAddress'];
            $Reported = $this->GetReportedPorts($Device);
            $Available = [];
            foreach ($Reported as $Transport => $Port) {
                if ($this->CheckPort($Host, $Port)) {
                    $Available[$Transport] = $Port;
                }
            }
            $Name = $this->GetDeviceName($Device);
            $Value = [
                'unitIPAddress' => $Host,
                'friendlyName'  => (string) ($Device['friendlyName'] ?? ''),
                'unitName'      => is_string($Device['unitName'] ?? null) ? $Device['unitName'] : '',
                'deviceType'    => (string) ($Device['deviceTypeGUI'] ?? $Device['deviceType'] ?? ''),
                'protocols'     => $this->ProtocolsToString($Available),
                'instanceID'    => 0,
                'name'          => $Name
            ];
            // Vorhandenen Konfigurator über Host und einen der gemeldeten Ports zuordnen
            // (mehrere Geräte können dieselbe IP mit unterschiedlichen Ports nutzen, z. B. VRM und Streaming Gateway)
            foreach ($Configurators as $InstanceID => $Config) {
                if (($Config['Host'] == $Host) && in_array($Config['Port'], $Reported, true)) {
                    $Value['instanceID'] = $InstanceID;
                    $Value['name'] = IPS_GetLocation($InstanceID);
                    unset($Configurators[$InstanceID]);
                    break;
                }
            }
            if (count($Available) > 0) {
                $Value['create'] = $this->GetCreate($Host, $Available, $Name);
            }
            $Values[] = $Value;
        }
        // Konfiguratoren, deren Gerät nicht gefunden wurde
        foreach ($Configurators as $InstanceID => $Config) {
            $Values[] = [
                'unitIPAddress' => $Config['Host'],
                'friendlyName'  => '',
                'unitName'      => '',
                'deviceType'    => '',
                'protocols'     => '',
                'instanceID'    => $InstanceID,
                'name'          => IPS_GetLocation($InstanceID)
            ];
        }
        $Form['actions'][0]['values'] = $Values;
        $this->SendDebug('FORM', count($Values) . ' entries', 0); // kein json_encode: enthält Zugangsdaten
        return json_encode($Form);
    }

    /**
     * Liefert die vom Gerät im Scan gemeldeten Ports je Protokoll.
     * Fehlt RCPPort (ältere Firmware), wird der Standardport 1756 angenommen.
     *
     * @param array $Device Daten der Scan-Antwort.
     *
     * @return array Protokoll => Port
     */
    private function GetReportedPorts(array $Device): array
    {
        $Ports = [];
        foreach (self::Protocols as $Transport => $Protocol) {
            if (array_key_exists($Protocol['Field'], $Device)) {
                $Port = (int) $Device[$Protocol['Field']];
            } else {
                $Port = ($Transport == 0) ? $Protocol['Default'] : 0;
            }
            if (($Port > 0) && ($Port <= 65535)) {
                $Ports[$Transport] = $Port;
            }
        }
        return $Ports;
    }

    /**
     * Prüft, ob ein TCP-Port des Geräts erreichbar ist.
     */
    private function CheckPort(string $Host, int $Port): bool
    {
        $Socket = @stream_socket_client('tcp://' . $Host . ':' . $Port, $ErrNo, $ErrStr, self::PortCheckTimeout);
        if ($Socket === false) {
            $this->SendDebug('Port ' . $Host . ':' . $Port, 'not reachable', 0);
            return false;
        }
        fclose($Socket);
        return true;
    }

    /**
     * Erzeugt die Anlage der Kette Konfigurator → Splitter → Client Socket.
     * Bei mehreren möglichen Protokollen wählt der Nutzer beim Anlegen aus (Variante 3 des Configurator-Elements).
     *
     * @param string $Host      Adresse des Geräts.
     * @param array  $Available Protokoll => Port der erreichbaren Protokolle.
     * @param string $Name      Name der neuen Konfigurator-Instanz.
     *
     * @return array create-Parameter des Configurator-Elements.
     */
    private function GetCreate(string $Host, array $Available, string $Name): array
    {
        $Creates = [];
        foreach ($Available as $Transport => $Port) {
            $IOConfig = [
                'Host'   => $Host,
                'Port'   => $Port,
                'Open'   => true,
                'UseSSL' => ($Transport == 2)
            ];
            if ($Transport == 2) {
                // Zertifikate der 'Bosch ST Root CA' sind nicht öffentlich bekannt, Prüfung wie im Splitter standardmäßig aus
                $IOConfig['VerifyPeer'] = false;
                $IOConfig['VerifyHost'] = false;
            }
            $Creates[self::Protocols[$Transport]['Caption'] . ' (Port ' . $Port . ')'] = [
                [
                    'moduleID'      => self::ModuleConfigurator,
                    'configuration' => new stdClass(),
                    'name'          => $Name
                ],
                [
                    'moduleID'      => self::ModuleSplitter,
                    'configuration' => [
                        'User'              => $this->ReadPropertyString('User'),
                        'Password'          => $this->ReadPropertyString('Password'),
                        'Transport'         => $Transport,
                        'Port'              => ($Port == self::Protocols[$Transport]['Default']) ? 0 : $Port,
                        'VerifyCertificate' => false
                    ]
                ],
                [
                    'moduleID'      => self::ModuleClientSocket,
                    'configuration' => $IOConfig
                ]
            ];
        }
        if (count($Creates) == 1) {
            return array_shift($Creates);
        }
        return $Creates;
    }

    /**
     * Liefert die vorhandenen Konfiguratoren mit Host und Port ihres Client Socket (nur lesend).
     *
     * @return array InstanzID => ['Host' => string, 'Port' => int]
     */
    private function GetExistingConfigurators(): array
    {
        $Result = [];
        foreach (IPS_GetInstanceListByModuleID(self::ModuleConfigurator) as $InstanceID) {
            $Splitter = IPS_GetInstance($InstanceID)['ConnectionID'];
            if ($Splitter == 0) {
                continue;
            }
            $IO = IPS_GetInstance($Splitter)['ConnectionID'];
            if ($IO == 0) {
                continue;
            }
            $Result[$InstanceID] = [
                'Host' => (string) IPS_GetProperty($IO, 'Host'),
                'Port' => (int) IPS_GetProperty($IO, 'Port')
            ];
        }
        return $Result;
    }

    /**
     * Name für neue Instanzen: Gerätename, sonst Modellbezeichnung, sonst Adresse.
     */
    private function GetDeviceName(array $Device): string
    {
        if (is_string($Device['unitName'] ?? null) && ($Device['unitName'] != '')) {
            return $Device['unitName'];
        }
        if (is_string($Device['friendlyName'] ?? null) && ($Device['friendlyName'] != '')) {
            return $Device['friendlyName'];
        }
        return $Device['unitIPAddress'];
    }

    /**
     * Anzeige der erreichbaren Protokolle für die Spalte 'Protokolle'.
     */
    private function ProtocolsToString(array $Available): string
    {
        $Parts = [];
        foreach ($Available as $Transport => $Port) {
            $Parts[] = self::Protocols[$Transport]['Caption'] . ' ' . $Port;
        }
        return implode(', ', $Parts);
    }

    private function DiscoverDevices(): array
    {
        $this->LogMessage($this->Translate('Background Discovery of BVIP Devices'), KL_NOTIFY);
        $DeviceData = [];
        $socket = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if (!$socket) {
            return $DeviceData;
        }
        socket_bind($socket, '0.0.0.0', 0);
        socket_set_option($socket, SOL_SOCKET, SO_BROADCAST, 1);
        socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);
        socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 0, 'usec' => 100000]);
        $Host = '';
        $Port = 0;
        socket_getsockname($socket, $Host, $Port);
        $message = "\x99\x39\xA4\x27" . openssl_random_pseudo_bytes(4) . "\xFF\x00" . pack('n', $Port);
        if (@socket_sendto($socket, $message, strlen($message), 0, '255.255.255.255', 1757) === false) {
            return $DeviceData;
        }
        usleep(100000);
        $i = 50;
        $buf = '';
        $Name = '';
        while ($i) {
            $ret = @socket_recvfrom($socket, $buf, 2048, 0, $Name, $Port);
            if ($ret == 0) {
                $i--;
                continue;
            }
            if (strlen($buf) > 32) {
                $Xml = @simplexml_load_string($buf);
                if (($Xml === false) || !isset($Xml->device)) {
                    $this->SendDebug($Name, 'invalid answer', 0);
                    continue;
                }
                $Data = json_decode(json_encode($Xml->device), true);
                if (!is_array($Data) || !isset($Data['unitIPAddress'])) {
                    continue;
                }
                $this->SendDebug($Name, $Data, 0);
                $DeviceData[] = $Data;
            }
        }
        socket_close($socket);
        return $DeviceData;
    }
}

/* @} */
