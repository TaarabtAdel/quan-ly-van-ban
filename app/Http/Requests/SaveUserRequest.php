<?php

namespace App\Http\Requests;

use App\Models\Record;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveUserRequest extends FormRequest
{
    private User $account;

    public function account(): User
    {
        return $this->account ??= $this->integer('id') ? User::findOrFail($this->integer('id')) : new User;
    }

    public function authorize(): bool
    {
        return $this->user()->role === 'Quản trị' || $this->user()->is($this->account());
    }

    public function rules(): array
    {
        $account = $this->account();
        $rules = [
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($account->id)],
            'password' => [$account->exists ? 'nullable' : 'required', 'string', 'min:8'],
        ];
        if ($this->user()->role === 'Quản trị') {
            $rules['department'] = 'required|string|max:60';
            if (! $this->user()->is($account)) {
                $rules['role'] = ['required', Rule::in(Record::ROLES)];
            }
        }

        return $rules;
    }
}
