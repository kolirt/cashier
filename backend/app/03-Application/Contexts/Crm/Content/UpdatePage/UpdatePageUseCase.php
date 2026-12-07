<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\UpdatePage;

use App\Application\Contexts\Crm\Content\Shared\PageAdditionResponse;
use App\Application\Contexts\Crm\Content\Shared\PageDataValidator;
use App\Application\Contexts\Crm\Content\Shared\PageResponse;
use App\Application\Contexts\Crm\Content\Shared\PageWithAdditionsResponse;
use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Application\Interfaces\Repositories\PageAddition\PageAdditionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Content\Entities\Page\Contexts\PageCrmContext;
use App\Domain\Content\Entities\Page\Page;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\Contexts\PageAdditionCrmContext;
use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Domain\Content\Entities\PageAddition\ValueObjects\PageAdditionId;
use App\Domain\Content\ValueObjects\PageAdditionStructure;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Infrastructure\Persistence\Eloquent\Models\FileModel;
use App\Infrastructure\Persistence\Eloquent\Models\PageAdditionModel;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Validation\ValidationException;

/**
 * Files have no domain entity in this system (see FileModel) — the file-uuid
 * ownership guard and the orphaned-file cleanup below talk to the Eloquent
 * model directly rather than through a repository abstraction, mirroring how
 * the rest of the codebase treats file storage.
 */
final readonly class UpdatePageUseCase
{
    public function __construct(
        private PageRepositoryInterface $pages,
        private PageAdditionRepositoryInterface $pageAdditions,
        private PermissionCheckerInterface $permissions,
        private PageDataValidator $dataValidator,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdatePageInput $input): PageWithAdditionsResponse
    {
        $pageId = PageId::fromString($input->id);
        $page = $this->pages->find($pageId);

        if (is_null($page)) {
            throw EntityNotFoundException::create('Page', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Content,
            PermissionAction::Update,
            scopeShopId: $page->getShopId(),
        );

        /** @var array{0: Page, 1: list<PageAddition>} $result */
        $result = $this->transaction->execute(function () use ($input, $pageId) {
            $page = $this->pages->lockForUpdate()->find($pageId);

            if (is_null($page)) {
                throw EntityNotFoundException::create('Page', $input->id);
            }

            $context = new PageCrmContext($page);

            foreach ($input->additions as $index => $additionInput) {
                $this->applyAddition($pageId, (int) $index, $additionInput);
            }

            if (!is_null($input->title)) {
                $context->rename(TranslatableString::fromArray($input->title));
            }

            $context->recordUpdated();

            $this->pages->save($page);

            return [$page, $this->pageAdditions->listByPage($pageId)];
        });

        [$page, $additions] = $result;

        $this->eventDispatcher->dispatchAll([$page]);

        return new PageWithAdditionsResponse(
            page: PageResponse::fromEntity($page),
            additions: array_map(
                fn (PageAddition $addition) => PageAdditionResponse::fromEntity($addition),
                $additions,
            ),
        );
    }

    /**
     * @param  array<string, mixed>  $additionInput
     */
    private function applyAddition(PageId $pageId, int $index, array $additionInput): void
    {
        $addition = $this->pageAdditions->find(PageAdditionId::fromString((string) $additionInput['id']));

        if (is_null($addition) || !$addition->getPageId()->equals($pageId)) {
            throw EntityNotFoundException::create('PageAddition', (string) $additionInput['id']);
        }

        $objectStructure = $addition->getObjectStructure();
        $arrayStructure = $addition->getArrayStructure();
        $errorPrefix = "additions.{$index}.";

        $payload = [
            'object_data' => array_key_exists('object_data', $additionInput)
                ? $additionInput['object_data']
                : $addition->getObjectData(),
            'array_data' => array_key_exists('array_data', $additionInput)
                ? $additionInput['array_data']
                : $addition->getArrayData(),
        ];

        $validated = $this->dataValidator->validate($addition, $payload, $errorPrefix);

        $this->guardFileReferences(
            $objectStructure,
            $validated['object_data'],
            $arrayStructure,
            $validated['array_data'],
            $addition->getId(),
            $errorPrefix,
        );

        $oldUuids = $this->collectFileUuids($objectStructure, $addition->getObjectData(), $arrayStructure, $addition->getArrayData());

        (new PageAdditionCrmContext($addition))->updateData($validated['object_data'], $validated['array_data']);

        $this->pageAdditions->save($addition);

        $newUuids = $this->collectFileUuids($objectStructure, $addition->getObjectData(), $arrayStructure, $addition->getArrayData());

        $this->deleteOrphanedFiles($addition->getId(), array_values(array_diff($oldUuids, $newUuids)));
    }

    /**
     * Every non-null file-field value must reference a file that was
     * uploaded for this exact block.
     */
    private function guardFileReferences(
        ?PageAdditionStructure $objectStructure,
        ?array $objectData,
        ?PageAdditionStructure $arrayStructure,
        ?array $arrayData,
        PageAdditionId $additionId,
        string $errorPrefix,
    ): void {
        $errors = [];

        if (!is_null($objectStructure) && !is_null($objectData)) {
            foreach ($objectStructure->fieldKeys() as $key) {
                if (!$objectStructure->isFile($key)) {
                    continue;
                }

                $uuid = $objectData[$key] ?? null;

                if (!is_null($uuid) && !$this->fileExists((string) $uuid, $additionId)) {
                    $errors["{$errorPrefix}object_data.{$key}"] = [__('content.file_not_found', ['uuid' => $uuid])];
                }
            }
        }

        if (!is_null($arrayStructure) && !is_null($arrayData)) {
            foreach ($arrayData as $itemIndex => $item) {
                foreach ($arrayStructure->fieldKeys() as $key) {
                    if (!$arrayStructure->isFile($key)) {
                        continue;
                    }

                    $uuid = $item[$key] ?? null;

                    if (!is_null($uuid) && !$this->fileExists((string) $uuid, $additionId)) {
                        $errors["{$errorPrefix}array_data.{$itemIndex}.{$key}"] = [__('content.file_not_found', ['uuid' => $uuid])];
                    }
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function fileExists(string $uuid, PageAdditionId $additionId): bool
    {
        return FileModel::query()
            ->where('uuid', $uuid)
            ->where('fileable_id', $additionId->getValueAsBinary())
            ->where('fileable_type', PageAdditionModel::class)
            ->exists();
    }

    /**
     * @return list<string>
     */
    private function collectFileUuids(
        ?PageAdditionStructure $objectStructure,
        ?array $objectData,
        ?PageAdditionStructure $arrayStructure,
        ?array $arrayData,
    ): array {
        $uuids = [];

        if (!is_null($objectStructure) && !is_null($objectData)) {
            foreach ($objectStructure->fieldKeys() as $key) {
                $value = $objectData[$key] ?? null;

                if ($objectStructure->isFile($key) && !is_null($value)) {
                    $uuids[] = (string) $value;
                }
            }
        }

        if (!is_null($arrayStructure) && !is_null($arrayData)) {
            foreach ($arrayData as $item) {
                foreach ($arrayStructure->fieldKeys() as $key) {
                    $value = $item[$key] ?? null;

                    if ($arrayStructure->isFile($key) && !is_null($value)) {
                        $uuids[] = (string) $value;
                    }
                }
            }
        }

        return $uuids;
    }

    /**
     * @param  list<string>  $uuids
     */
    private function deleteOrphanedFiles(PageAdditionId $additionId, array $uuids): void
    {
        if ($uuids === []) {
            return;
        }

        FileModel::query()
            ->where('fileable_type', PageAdditionModel::class)
            ->where('fileable_id', $additionId->getValueAsBinary())
            ->whereIn('uuid', $uuids)
            ->get()
            ->each
            ->delete();
    }
}
