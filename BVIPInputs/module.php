<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/BVIPPinBase.php';

/*
 * @addtogroup bvip
 * @{
 *
 * @package       BVIP
 * @file          module.php
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 * @version       3.10
 *
 */

/**
 * BVIPInputs: Alarmeingänge des Geräts.
 */
class BVIPInputs extends BVIPPinBase
{
    protected const IdentPrefix = 'INPUT_';
    protected const VariableName = 'Input %d';
    protected const TagNumber = RCPTag::TAG_NBR_OF_ALARM_IN;
    protected const TagState = RCPTag::TAG_INPUT_PIN_STATE;
    protected const TagName = RCPTag::TAG_INPUT_PIN_NAME;

    protected static $RCPTags = [RCPTag::TAG_INPUT_PIN_STATE];

    protected function RegisterPinVariable(string $Ident, int $Index): void
    {
        $this->RegisterVariableBoolean($Ident, sprintf($this->Translate(static::VariableName), $Index), '~Alert');
    }
}

/* @} */
