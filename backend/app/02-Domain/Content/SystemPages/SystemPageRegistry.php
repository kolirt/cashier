<?php

declare(strict_types=1);

namespace App\Domain\Content\SystemPages;

use App\Domain\Content\ValueObjects\PageAdditionStructure;

/**
 * The source of truth for system pages (the medis PageSeeder equivalent,
 * defined in code per the crm:sync-permissions pattern). The
 * `content:sync-pages` command syncs it into the database per shop:
 * missing pages/blocks are created, existing data is never overwritten.
 */
final class SystemPageRegistry
{
    /**
     * @return list<SystemPageDefinition>
     */
    public static function all(): array
    {
        return [
            new SystemPageDefinition(
                key: 'home',
                title: ['uk' => 'Головна'],
                additions: [
                    new SystemAdditionDefinition(
                        key: 'banner',
                        title: 'Банер',
                        description: 'Банери на головній сторінці',
                        arrayItemTitle: 'Банер',
                        arrayStructure: PageAdditionStructure::fromArray([
                            'url' => ['label' => 'Посилання', 'type' => 'input', 'rules' => 'required|string|max:255', 'cast' => null],
                            'image' => ['label' => 'Зображення', 'type' => 'image', 'rules' => 'nullable', 'cast' => null],
                        ]),
                        arrayData: [],
                        sortOrder: 0,
                    ),
                    new SystemAdditionDefinition(
                        key: 'benefits',
                        title: 'Переваги',
                        description: 'Блок переваг на головній',
                        objectStructure: PageAdditionStructure::fromArray([
                            'heading' => ['label' => 'Заголовок', 'type' => 'input', 'rules' => 'required|string|max:255', 'cast' => null],
                            'text' => ['label' => 'Текст', 'type' => 'textarea', 'rules' => 'nullable|string|max:5000', 'cast' => null],
                            'is_visible' => ['label' => 'Показувати блок', 'type' => 'boolean', 'rules' => 'required|boolean', 'cast' => 'bool'],
                        ]),
                        objectData: [
                            'heading' => ['uk' => 'Чому ми'],
                            'text' => null,
                            'is_visible' => true,
                        ],
                        sortOrder: 1,
                    ),
                ],
            ),
        ];
    }
}
