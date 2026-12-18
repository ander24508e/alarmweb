<?php

namespace App\Http\Controllers;

use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;

class ShortRedirectController extends Controller
{
    public function __invoke(string $slug): RedirectResponse
    {
        $link = Redirect::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();

        return str_starts_with($link->destination, '/')
            ? redirect()->to($link->destination)
            : redirect()->away($link->destination);
    }
}
