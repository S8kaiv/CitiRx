<?php

namespace App\Http\Requests\Admin;

class BulkIncludeResearchParticipantsRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'snapshot' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'confirmed_eligibility' => ['accepted'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'current_password' => ['required', 'string', 'current_password:web'],
        ];
    }
}
