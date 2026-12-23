<?php

namespace App\Http\Responses;

use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request)
    {
        // Bấm Back sau khi đăng xuất không được thấy lại dữ liệu cũ.
        Inertia::clearHistory();

        return redirect()->route('login');
    }
}
