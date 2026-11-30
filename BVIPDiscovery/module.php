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
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.1
 *
 */

/**
 * RCPPlusDiscovery sucht BVIP-Geräte per UDP-Broadcast und legt je Gerät die Kette
 * Konfigurator → Splitter → Client Socket an. Welche Protokolle (RCP+, HTTP, HTTPS) möglich sind,
 * ergibt sich aus den vom Gerät gemeldeten Ports und einer Erreichbarkeitsprüfung.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       3.1
 *
 * @example <b>Ohne</b>
 *
 */
class RCPPlusDiscovery extends IPSModuleStrict
{
    use \BVIP\DebugHelper;

    public const ModuleConfigurator = BVIPGUID::Configurator;
    public const ModuleSplitter = BVIPGUID::Splitter;
    public const ModuleClientSocket = BVIPGUID::ClientSocket;

    /**
     * Protokolle wie im Splitter (Property Transport): Feld der Scan-Antwort, Standardport, Bezeichnung.
     */
    public const Protocols = [
        0 => ['Field' => 'RCPPort', 'Default' => 1756, 'Caption' => 'RCP+'],
        1 => ['Field' => 'HTTPPort', 'Default' => 80, 'Caption' => 'HTTP'],
        2 => ['Field' => 'HTTPSPort', 'Default' => 443, 'Caption' => 'HTTPS']
    ];

    /** Zeit in Sekunden für die Erreichbarkeitsprüfung (alle Ports gleichzeitig) */
    private const PortCheckTimeout = 0.5;
    /** UDP-Port und Wartezeit in Sekunden für die Antworten auf den Scan (Geräte antworten innerhalb von 2 s) */
    private const ScanPort = 1757;
    private const ScanTimeout = 2.5;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString(BVIPProperty::User, 'service');
        $this->RegisterPropertyString(BVIPProperty::Password, '');
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Configurators = $this->GetExistingConfigurators();
        $this->SendDebug('Existing', $Configurators, 0);
        $Values = [];
        $Devices = $this->DiscoverDevices();
        // Alle Ports aller Geräte gleichzeitig prüfen
        $Checks = [];
        foreach ($Devices as $Index => $Device) {
            foreach ($this->GetReportedPorts($Device) as $Transport => $Port) {
                $Checks[$Index . ':' . $Transport] = [$Device['unitIPAddress'], $Port];
            }
        }
        $Reachable = $this->CheckPorts($Checks);
        foreach ($Devices as $Index => $Device) {
            $Host = $Device['unitIPAddress'];
            $Reported = $this->GetReportedPorts($Device);
            $Available = [];
            foreach ($Reported as $Transport => $Port) {
                if ($Reachable[$Index . ':' . $Transport] ?? false) {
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
     * Prüft gleichzeitig, welche TCP-Ports erreichbar sind (asynchroner Verbindungsaufbau, gemeinsame Frist).
     *
     * @param array $Checks Schlüssel => [Host, Port]
     *
     * @return array Schlüssel => erreichbar
     */
    private function CheckPorts(array $Checks): array
    {
        $Result = [];
        $Pending = [];
        foreach ($Checks as $Key => [$Host, $Port]) {
            $Result[$Key] = false;
            $Socket = @stream_socket_client('tcp://' . $Host . ':' . $Port, $ErrNo, $ErrStr, self::PortCheckTimeout, STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT);
            if ($Socket !== false) {
                $Pending[$Key] = $Socket;
            }
        }
        $Deadline = microtime(true) + self::PortCheckTimeout;
        while ((count($Pending) > 0) && (($Left = $Deadline - microtime(true)) > 0)) {
            $Read = null;
            $Write = $Pending;
            $Except = $Pending; // Windows meldet einen fehlgeschlagenen Verbindungsaufbau hier
            if (@stream_select($Read, $Write, $Except, 0, (int) ($Left * 1000000)) === false) {
                break;
            }
            foreach ($Pending as $Key => $Socket) {
                if (in_array($Socket, $Write, true) || in_array($Socket, $Except, true)) {
                    // Verbunden ist der Socket nur, wenn die Gegenstelle bekannt ist
                    $Result[$Key] = in_array($Socket, $Write, true) && (@stream_socket_get_name($Socket, true) !== false);
                    fclose($Socket);
                    unset($Pending[$Key]);
                }
            }
        }
        foreach ($Pending as $Socket) {
            fclose($Socket);
        }
        foreach ($Result as $Key => $Reachable) {
            if (!$Reachable) {
                $this->SendDebug('Port ' . implode(':', $Checks[$Key]), 'not reachable', 0);
            }
        }
        return $Result;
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
        $this->LogMessage($this->Translate('Background discovery of RCP Plus devices'), KL_NOTIFY);
        $DeviceData = [];
        $socket = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if (!$socket) {
            return $DeviceData;
        }
        socket_bind($socket, '0.0.0.0', 0);
        socket_set_option($socket, SOL_SOCKET, SO_BROADCAST, 1);
        socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);
        $Host = '';
        $Port = 0;
        socket_getsockname($socket, $Host, $Port);
        $message = "\x99\x39\xA4\x27" . openssl_random_pseudo_bytes(4) . "\xFF\x00" . pack('n', $Port);
        // Anfrage gleichzeitig in alle Netze: allgemeiner Broadcast und Broadcast je Netzwerkschnittstelle
        $Sent = 0;
        foreach ($this->GetBroadcastAddresses() as $Address) {
            if (@socket_sendto($socket, $message, strlen($message), 0, $Address, self::ScanPort) !== false) {
                $Sent++;
            }
        }
        if ($Sent == 0) {
            socket_close($socket);
            return $DeviceData;
        }
        // Geräte antworten mit einer zufälligen Verzögerung von bis zu 2 Sekunden (RCP Plus Reference Kap. 1.5)
        $Received = [];
        $Deadline = microtime(true) + self::ScanTimeout;
        while (($Left = $Deadline - microtime(true)) > 0) {
            $Read = [$socket];
            $Write = null;
            $Except = null;
            if (@socket_select($Read, $Write, $Except, 0, (int) ($Left * 1000000)) < 1) {
                continue;
            }
            $buf = '';
            $Name = '';
            if (!@socket_recvfrom($socket, $buf, 4096, 0, $Name, $Port) || (strlen($buf) <= 32)) {
                continue;
            }
            $Xml = @simplexml_load_string($buf);
            if (($Xml === false) || !isset($Xml->device)) {
                $this->SendDebug($Name, 'invalid answer', 0);
                continue;
            }
            $Data = json_decode(json_encode($Xml->device), true);
            if (!is_array($Data) || !isset($Data['unitIPAddress'])) {
                continue;
            }
            // Ein Gerät antwortet auf jede Anfrage (eine je Broadcast-Adresse); VRM und Gateway teilen sich eine IP, daher mit RCP-Port
            $Key = $Data['unitIPAddress'] . ':' . ($this->GetReportedPorts($Data)[0] ?? 0);
            if (isset($Received[$Key])) {
                continue;
            }
            $Received[$Key] = true;
            $this->SendDebug($Name, $Data, 0);
            $DeviceData[] = $Data;
        }
        socket_close($socket);
        return $DeviceData;
    }

    /**
     * Broadcast-Adressen: 255.255.255.255 und die Broadcast-Adresse jeder IPv4-Schnittstelle (ohne Loopback).
     * Manche Systeme senden den allgemeinen Broadcast nur über eine Schnittstelle.
     *
     * @return string[]
     */
    private function GetBroadcastAddresses(): array
    {
        $Addresses = ['255.255.255.255'];
        $Interfaces = function_exists('net_get_interfaces') ? @net_get_interfaces() : false;
        if (!is_array($Interfaces)) {
            return $Addresses;
        }
        foreach ($Interfaces as $Interface) {
            foreach ($Interface['unicast'] ?? [] as $Unicast) {
                if ((($Unicast['family'] ?? 0) != AF_INET) || !isset($Unicast['address'], $Unicast['netmask'])) {
                    continue;
                }
                $Ip = ip2long($Unicast['address']);
                $Mask = ip2long($Unicast['netmask']);
                if (($Ip === false) || ($Mask === false) || (($Ip >> 24) == 127)) {
                    continue;
                }
                $Addresses[] = long2ip(($Ip & $Mask) | (~$Mask & 0xFFFFFFFF));
            }
        }
        return array_values(array_unique($Addresses));
    }
}

/* @} */
