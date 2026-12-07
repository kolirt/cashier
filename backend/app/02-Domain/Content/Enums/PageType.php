<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * System pages are created per shop from the in-code SystemPageRegistry and
 * cannot be deleted; custom pages are created and deleted from the CRM.
 */
enum PageType: string
{
    case System = 'system';
    case Custom = 'custom';

    public function getValue(): string
    {
        return $this->value;
    }
}
