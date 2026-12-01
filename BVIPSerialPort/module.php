<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPBase.php';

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
 * RCPPlusSerialPort: Serielle Schnittstelle des Geräts als I/O für andere Instanzen (transparente Daten).
 */
class RCPPlusSerialPort extends BVIPBase
{
    /** Datenpaket „Simple“ (RX) an die Kinder */
    private const ToChildren = '{018EF6B5-AB94-40C6-AA53-46943E824ACF}';
    /** Eigenschaften */
    private const PropertyNumber = 'Number';
    /** Einstellungen des Ports: Eigenschaft => [RCP-Tag, Datentyp, Beschreibung des Fehlers] */
    private const PortSettings = [
        'Speed'      => [RCPTag::TAG_SERIAL_PORT_RATE, RCPDataType::RCP_T_DWORD, 'Set baud rate'],
        'Bits'       => [RCPTag::TAG_SERIAL_PORT_BITS, RCPDataType::RCP_T_OCTET, 'Set data bits'],
        'StopBits'   => [RCPTag::TAG_SERIAL_PORT_STBITS, RCPDataType::RCP_T_OCTET, 'Set stop bits'],
        'Par'        => [RCPTag::TAG_SERIAL_PORT_PAR, RCPDataType::RCP_T_OCTET, 'Set parity'],
        'Mode'       => [RCPTag::TAG_SERIAL_PORT_MODE_VAL, RCPDataType::RCP_T_OCTET, 'Set RS232/RS485 mode'],
        'HalfDuplex' => [RCPTag::TAG_SERIAL_PORT_HD_MODE_VAL, RCPDataType::RCP_T_OCTET, 'Set duplex mode']
    ];
    /** Kopf der transparenten Daten beim Senden */
    private const TransparentHeader = "\x00\x00\xff\xff";

    protected static $RCPTags = [RCPTag::TAG_TRANSFER_TRANSPARENT_DATA];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(self::PropertyNumber, 1);
        $this->RegisterPropertyInteger('Speed', 9600);
        $this->RegisterPropertyInteger('Bits', 8);
        $this->RegisterPropertyInteger('StopBits', 1);
        $this->RegisterPropertyInteger('Par', 0);
        $this->RegisterPropertyInteger('Mode', 1);
        $this->RegisterPropertyInteger('HalfDuplex', 0);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        if ($this->HasActiveParent()) {
            $this->IOChangeState(IS_ACTIVE);
        }
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Ports = $this->GetNbrOfSerialPorts();
        if ($Ports == 0) {
            // Statusliste behalten, damit der Fehlerstatus im Formular erklärt wird
            return json_encode([
                'elements' => [['type' => 'Label', 'caption' => 'Device has no serial port!']],
                'status'   => $Form['status']
            ]);
        }
        $Options = [];
        for ($Port = 1; $Port <= $Ports; $Port++) {
            $Options[] = ['caption' => 'COM' . $Port, 'value' => $Port];
        }
        $Form['elements'][0]['options'] = $Options;
        return json_encode($Form);
    }

    /**
     * Interne Funktion des SDK. Daten der Kinder an die serielle Schnittstelle senden.
     */
    public function ForwardData(string $JSONString): string
    {
        $Data = json_decode($JSONString, true);
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_TRANSFER_TRANSPARENT_DATA;
        $RCPData->DataType = RCPDataType::RCP_P_OCTET;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = $this->ReadPropertyInteger(self::PropertyNumber);
        $RCPData->Payload = self::TransparentHeader . (string) hex2bin((string) $Data['Buffer']); // IPSModuleStrict: hex-kodiert
        $Reply = $this->Send($RCPData);
        if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
            $this->EchoRCPError('Write data to serial port', $Reply);
            return '';
        }
        if (substr((string) $Reply->Payload, 0, 1) != "\x01") {
            echo $this->Translate('Access to the serial port denied.') . PHP_EOL;
            return '';
        }
        return '';
    }

    /**
     * Ohne Funktion, die serielle Schnittstelle hat keinen Zustand (Instanz-Funktion BVIP_RequestState).
     */
    public function RequestState(): bool
    {
        return true;
    }

    protected function IOChangeState(int $State): void
    {
        parent::IOChangeState($State);
        if ($State != IS_ACTIVE) {
            return;
        }
        // Deaktivierte Instanz: Symcon führt ApplyChanges trotzdem aus (z. B. beim Neuladen der Module).
        // Den Port dann nicht auf transparent umstellen, sonst geht eine andere Funktion (z. B. PTZ) verloren (live gesehen).
        if (IPS_GetObject($this->InstanceID)['ObjectIsDisabled']) {
            $this->SetStatus(IS_INACTIVE);
            return;
        }
        if ($this->GetNbrOfSerialPorts() < $this->ReadPropertyInteger(self::PropertyNumber)) {
            // Der Hinweis steht über Status 202 im Formular
            $this->SetStatus(IS_EBASE + 2);
            return;
        }
        $this->SetStatus(IS_ACTIVE);
        $this->ConfigAndOpenPort();
    }

    protected function DecodeRCPEvent(RCPData $RCPData): void
    {
        if ($RCPData->Num != $this->ReadPropertyInteger(self::PropertyNumber)) {
            return;
        }
        $this->SendDataToChildren(json_encode(['DataID' => self::ToChildren, 'Buffer' => bin2hex((string) $RCPData->Payload)]));
    }

    /**
     * Schaltet den Port auf transparente Daten und überträgt die Einstellungen.
     */
    private function ConfigAndOpenPort(): bool
    {
        $Settings = ['' => [RCPTag::TAG_SERIAL_PORT_APP_VAL, RCPDataType::RCP_T_OCTET, 'Set serial port to transparent']] + self::PortSettings;
        foreach ($Settings as $Property => [$Tag, $DataType, $Context]) {
            $RCPData = new RCPData();
            $RCPData->Tag = $Tag;
            $RCPData->DataType = $DataType;
            $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
            $RCPData->Num = $this->ReadPropertyInteger(self::PropertyNumber);
            $RCPData->Payload = ($Property === '') ? 0xff : $this->ReadPropertyInteger($Property);
            $Reply = $this->Send($RCPData);
            if ($Reply->Error != RCPError::RCP_ERROR_NO_ERROR) {
                $this->EchoRCPError($Context, $Reply);
                return false; // keine Folgeanfragen, damit keine Doppelmeldungen entstehen
            }
        }
        return true;
    }
}

/* @} */
