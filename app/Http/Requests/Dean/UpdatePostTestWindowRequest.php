<?php

namespace App\Http\Requests\Dean;

use App\Http\Requests\Admin\UpdatePostTestWindowRequest as AdminUpdatePostTestWindowRequest;

class UpdatePostTestWindowRequest extends AdminUpdatePostTestWindowRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'dean';
    }
}
