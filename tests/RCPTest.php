<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../libs/BVIPRCPClass.php';

/**
 * Prüft RCPFrame und RCPData gegen einen echten Mitschnitt (Anfrage TAG_REG_MD5_RANDOM an eine FLEXIDOME IP 4000i,
 * live aufgezeichnet 2026-11-30 über TCP-Port 1756) und den JSON-Transport zwischen Splitter und Kindern.
 */
class RCPTest extends TestCase
{
    /** Antwort des Geräts auf TAG_REG_MD5_RANDOM (inkl. 4 Byte TCP-Kopf) */
    private const ReplyMD5Random = '03000025ff0510300101012400000000000000113266363234623430356433313362383200';

    public function testEncodeRequest(): void
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_REG_MD5_RANDOM;
        $RCPData->DataType = RCPDataType::RCP_P_STRING;
        $RCPData->RW = RCPReadWrite::RCP_DO_READ;
        $Frame = new RCPFrame($RCPData);
        $Frame->Reserved = 1;
        // TCP-Kopf (Länge 21) + Tag, Typ, RW, Aktion Request, FrameID 1, ClientID 0, SessionID 0, Num 0, Länge 1, Payload "\0"
        $this->assertSame('03000015' . 'ff051030' . '0001' . '0000' . '00000000' . '0000' . '0001' . '00', bin2hex($Frame->EncodeFrame()));
    }

    public function testEncodeReadRequestsWithoutPayload(): void
    {
        // Lesebefehle haben keine Payload; unter strict_types darf das nicht zu einem TypeError führen (bisher als 0 gesendet)
        foreach ([RCPDataType::RCP_F_FLAG => '00', RCPDataType::RCP_T_OCTET => '00', RCPDataType::RCP_T_WORD => '0000', RCPDataType::RCP_T_DWORD => '00000000', RCPDataType::RCP_P_STRING => '00'] as $DataType => $Payload) {
            $RCPData = new RCPData();
            $RCPData->Tag = RCPTag::TAG_ETH_LINK_STATUS;
            $RCPData->DataType = $DataType;
            $RCPData->RW = RCPReadWrite::RCP_DO_READ;
            $this->assertSame($Payload, bin2hex((new RCPFrame($RCPData))->Payload), RCPDataType::ToString($DataType));
        }
    }

    public function testDecodeReply(): void
    {
        $Packet = substr(hex2bin(self::ReplyMD5Random), 4);
        $Frame = new RCPFrame($Packet);
        $this->assertSame(RCPTag::TAG_REG_MD5_RANDOM, $Frame->Tag);
        $this->assertSame(RCPDataType::RCP_P_STRING, $Frame->DataType);
        $this->assertSame(RCPAction::RCP_Reply, $Frame->Action);
        $this->assertSame(1, $Frame->Reserved);
        $RCPData = new RCPData();
        $RCPData->FromRCPFrame($Frame);
        $this->assertSame(RCPError::RCP_ERROR_NO_ERROR, $RCPData->Error);
        $this->assertSame('2f624b405d313b82', $RCPData->Payload);
    }

    public function testDecodeStringWithoutNull(): void
    {
        // Wie ReplyMD5Random, aber ohne abschließende Null (Länge 0x10): so antwortet ein VRM (live 2026-11-30)
        $Packet = hex2bin('ff051030' . '0101' . '0124' . '00000000' . '0000' . '0010' . '32663632346234303564333133623832');
        $RCPData = new RCPData();
        $RCPData->FromRCPFrame(new RCPFrame($Packet));
        $this->assertSame(RCPError::RCP_ERROR_NO_ERROR, $RCPData->Error);
        $this->assertSame('2f624b405d313b82', $RCPData->Payload);
    }

    public function testDecodeError(): void
    {
        // Fehlerantwort auf CONF_BICOM_COMMAND mit RCP_ERROR_INVALID_SESSION_ID (live, Kamera ohne PTZ)
        $Frame = new RCPFrame(hex2bin('09a50c31' . '0301' . '0043' . '34958df6' . '0001' . '0001' . 'b0'));
        $this->assertSame(RCPAction::RCP_Error, $Frame->Action);
        $RCPData = new RCPData();
        $RCPData->FromRCPFrame($Frame);
        $this->assertSame(RCPError::RCP_ERROR_INVAILD_SESSION_ID, $RCPData->Error);
    }

    public static function PayloadVectors(): array
    {
        return [
            'binary' => [RCPDataType::RCP_P_OCTET, implode('', array_map('chr', range(0, 255)))],
            'utf8'   => [RCPDataType::RCP_P_UNICODE, 'K1 Haustür'],
            'bool'   => [RCPDataType::RCP_F_FLAG, true],
            'int'    => [RCPDataType::RCP_T_DWORD, 4026535747],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('PayloadVectors')]
    public function testJSONRoundTrip(int $DataType, mixed $Payload): void
    {
        $RCPData = new RCPData();
        $RCPData->Tag = RCPTag::TAG_BICOM_COMMAND;
        $RCPData->DataType = $DataType;
        $RCPData->RW = RCPReadWrite::RCP_DO_WRITE;
        $RCPData->Num = 3;
        $RCPData->Payload = $Payload;
        $JSON = $RCPData->ToJSONString('{0E1D027B-E420-4F8E-91E7-59FFA485F8FD}');
        $this->assertNotFalse(json_decode($JSON), 'JSON muss gültiges UTF-8 sein');
        $Copy = new RCPData();
        $this->assertTrue($Copy->FromJSONString($JSON));
        $this->assertSame($Payload, $Copy->Payload);
        $this->assertSame(3, $Copy->Num);
        $this->assertSame(RCPTag::TAG_BICOM_COMMAND, $Copy->Tag);
    }

    public function testFromJSONStringRejectsMethodRequest(): void
    {
        $RCPData = new RCPData();
        $this->assertFalse($RCPData->FromJSONString(json_encode(['DataID' => 'x', 'Method' => 'ReadFirmware'])));
    }
}
