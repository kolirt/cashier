<?php

declare(strict_types=1);

namespace App\Shared\Queue;

enum QueueType: string
{
    case Default = 'default';
    case Frontpad = 'frontpad';
    case Checkbox = 'checkbox';
    case Glovo = 'glovo';
    case Notifications = 'notifications';

    public function getValue(): string
    {
        return $this->value;
    }
}
