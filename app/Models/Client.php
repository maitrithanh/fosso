<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Client as PassportClient;

class Client extends PassportClient
{
    protected function casts(): array
    {
        return ['post_logout_redirect_uris' => 'array', 'skip_consent' => 'boolean'];
    }

    /** App của mình thì vào thẳng, không hỏi "cho phép truy cập?". */
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return $this->firstParty() && $this->skip_consent;
    }
}
