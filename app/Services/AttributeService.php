<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attribute;
use App\Services\DataTable\DataTable;

class AttributeService
{
    /**
     * Context model.
     */
    private Attribute $model;

    /**
     * Create a new AttributeService instance.
     */
    public function __construct()
    {
        $this->setAttribute(new Attribute());
    }

    /**
     * Get the value of model.
     */
    public function getAttribute(): Attribute
    {
        return $this->model;
    }

    /**
     * Set the value of model.
     *
     * @param Attribute $model
     */
    public function setAttribute(Attribute $model): self
    {
        $this->model = $model;

        return $this;
    }

    /**
     * Get the datatable for the index page.
     */
    public function getIndexMethodDatatable(): DataTable
    {
        return (new DataTable(
            Attribute::query()
        ))
            ->setColumn('action', 'Action')
            ->setColumn('id', '#', true, true)
            ->setColumn('name', 'Name', true, true)
            ->setColumn('created_at', 'Created', true, true)
            ->setDateColumn('created_at', 'dd.mm.YYYY H:i')
            ->run();
    }

    /**
     * Create the attribute with its values.
     *
     * @param array $validatedRequest
     */
    public function createAttribute(array $validatedRequest): self
    {
        $attribute = new Attribute();
        $attribute->fill($validatedRequest);
        $attribute->creator_id = auth()->id();
        $attribute->save();

        $this->setAttribute($attribute);
        $this->syncValues($validatedRequest['values'] ?? []);

        return $this;
    }

    /**
     * Update the attribute and its values.
     *
     * @param array $validatedRequest
     */
    public function updateAttribute(array $validatedRequest): self
    {
        $attribute = $this->getAttribute();
        $changeLoggerService = new ChangeLoggerService($attribute);

        $attribute->update($validatedRequest);
        $this->syncValues($validatedRequest['values'] ?? []);

        $changeLoggerService->logChanges($attribute);

        (new CacheService())->clearProductCache();

        return $this;
    }

    /**
     * Whether any variant (including soft deleted ones) uses a value of the attribute.
     */
    public function isInUse(): bool
    {
        return $this->getAttribute()->values()->whereHas('variants')->exists();
    }

    /**
     * Update existing values, create new ones and delete removed ones.
     * The request validates that removed values are not used by any variant.
     *
     * @param array<int, array{id?: null|int, value: string}> $values
     */
    private function syncValues(array $values): void
    {
        $attribute = $this->getAttribute();
        $keptIds = [];

        // validated() can return rows out of order (it is built rule by rule), so sort by the submitted index.
        ksort($values);

        foreach (array_values($values) as $position => $data) {
            $value = $attribute->values()->updateOrCreate(
                ['id' => $data['id'] ?? null],
                ['value' => $data['value'], 'position' => $position],
            );

            $keptIds[] = $value->id;
        }

        $attribute->values()->whereNotIn('id', $keptIds)->delete();
    }
}
