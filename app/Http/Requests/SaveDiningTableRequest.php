<?php

namespace App\Http\Requests;

use App\Models\DiningTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDiningTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('tables.manage') ?? false;
    }

    public function rules(): array
    {
        $branch = $this->attributes->get('activeBranch');
        $table = $this->route('table');
        $branchId = $table instanceof DiningTable ? $table->branch_id : $branch?->id;

        return [
            'number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('dining_tables', 'number')
                    ->where(fn ($q) => $q->where('branch_id', $branchId))
                    ->ignore($table instanceof DiningTable ? $table->id : null),
            ],
            'label' => ['nullable', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
