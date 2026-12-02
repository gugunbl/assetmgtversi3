<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name'=> 'required',
            'email' => 'required|unique:users,email|email',
            'password' => 'required|confirmed|min:6',
            'company_id' => 'nullable|array',
            'company_id.*' => 'exists:companies,id',
            'id_project' => 'nullable|array',
            'id_project.*' => 'exists:m_project,id_project'
        ];
    }
}
