<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $targetUser = $this->route('user');
        $ignoreUserId = $targetUser instanceof User ? $targetUser->id : $this->user()->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($ignoreUserId),
            ],
            'profile_photo' => ['nullable', 'image', 'max:2048'],
            'signature' => ['nullable', 'image', 'mimes:png', 'max:2048'],
            'remove_signature' => ['nullable', 'boolean'],
            'proficiency' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'gender' => ['nullable', 'string', 'max:20', 'in:Male,Female,Other,male,female,other'],
            'nrc_passport' => ['nullable', 'string', 'max:50'],
            'default_portal' => ['nullable', 'string', 'in:admin,instructor,student,contributor,parent'],
        ];
    }
}
