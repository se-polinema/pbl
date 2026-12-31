<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;

/** Adds the campus identifiers, for staff of the block and for teammates (D17). No email or phone. */
class MemberUserResource extends PublicUserResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'nim' => $this->nim,
            'nip' => $this->nip,
        ];
    }
}
