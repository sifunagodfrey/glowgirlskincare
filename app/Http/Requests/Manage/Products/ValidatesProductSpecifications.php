<?php

namespace App\Http\Requests\Manage\Products;

trait ValidatesProductSpecifications
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('specifications_json')) {
            return;
        }

        $json = $this->input('specifications_json');
        $rows = is_string($json) ? json_decode($json, true) : null;
        if (! is_array($rows) || ! array_is_list($rows)) {
            $this->merge(['specifications' => false]);

            return;
        }

        foreach ($rows as &$row) {
            if (! is_array($row)) {
                continue;
            }
            foreach (['name', 'value'] as $field) {
                if (is_string($row[$field] ?? null)) {
                    $row[$field] = trim($row[$field]);
                }
            }
        }
        unset($row);

        $this->merge(['specifications' => $rows]);
    }

    protected function specificationRules(): array
    {
        return [
            'specifications' => ['nullable', 'array', 'list'],
            'specifications.*' => ['required', 'array:name,value'],
            'specifications.*.name' => ['required', 'string', 'max:100'],
            'specifications.*.value' => ['required', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'specifications.*.name' => 'specification name',
            'specifications.*.value' => 'specification value',
        ];
    }
}
