<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\PosUangSaku;

class UpdatePosUangSakuRequest extends StorePosUangSakuRequest
{
    public function authorize(): bool
    {
        $pos = $this->route('pos');

        return $this->user() !== null
            && $pos instanceof PosUangSaku
            && $this->user()->can('update', $pos);
    }
}