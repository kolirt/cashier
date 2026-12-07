<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Block field types (ported from the medis PageAdditionStructureTypeEnum).
 * The CRM editor renders the input widget by this type.
 *
 * Multilingual rule: text-carrying fields (Input, Textarea) WITHOUT a cast
 * store their value as a `{locale: value}` map; every other type (and any
 * cast field) stores the raw value as-is.
 */
enum PageFieldType: string
{
    case Input = 'input';
    case Textarea = 'textarea';
    case Image = 'image';
    case Pdf = 'pdf';
    case Boolean = 'boolean';
    case IconSelect = 'icon-select';
    case CategorySelect = 'category-select';
    case ProductSelect = 'product-select';
    case HourSelect = 'hour-select';

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Text types hold client-facing copy and are stored per locale (unless
     * the field carries a cast — then the value is a raw scalar).
     */
    public function isText(): bool
    {
        return $this === self::Input || $this === self::Textarea;
    }

    /**
     * File types hold a file UUID from the polymorphic files table.
     */
    public function isFile(): bool
    {
        return $this === self::Image || $this === self::Pdf;
    }
}
