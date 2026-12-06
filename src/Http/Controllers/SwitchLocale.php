<?php

namespace Best\Blueprint\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * GET /locale/{locale}: remembers the visitor's language (one of blueprint.locales) and goes back.
 *
 * "Back" is only followed on the same host; a Referer from another site (or another tenant) goes home instead,
 * so the route is never an open redirect.
 */
final class SwitchLocale
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, (array) config('blueprint.locales', ['en']), true), 404);

        $request->session()->put('locale', $locale);

        $previous = url()->previous('/');
        $host = parse_url($previous, PHP_URL_HOST);

        return redirect()->to(is_string($host) && strcasecmp($host, $request->getHost()) === 0 ? $previous : '/');
    }
}
