<?php

namespace App\Http\Requests;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('branches.manage') ?? false;
    }

    public function rules(): array
    {
        $branch = $this->route('branch');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash', Rule::unique('branches', 'slug')->ignore($branch instanceof Branch ? $branch->id : null)],
            'code' => ['required', 'string', 'max:20', 'alpha_num', Rule::unique('branches', 'code')->ignore($branch instanceof Branch ? $branch->id : null)],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i'],
            'is_active' => ['nullable', 'boolean'],
            'auto_approve_max_amount' => ['required', 'integer', 'min:0', 'max:50000000'],
            'auto_approve_max_qty' => ['required', 'integer', 'min:1', 'max:500'],
            'brand_name_override' => ['nullable', 'string', 'max:120'],
            'tagline_override' => ['nullable', 'string', 'max:200'],
        ];
    }
}
