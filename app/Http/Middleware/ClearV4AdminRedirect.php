<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin of a CMS v4 site lived at /admin/v4.x.y/ and v4 sent /admin there with a 301,
 * which browsers keep. After the switch to v10 the client's browser still goes from /admin
 * to the old path without asking the server. This answers the old path with a page that
 * clears the browser's cache for the site (Clear-Site-Data: Chrome and Firefox drop the stored
 * 301; Safari does not) and continues to /admin?v10: the stored 301 is for /admin exactly, so
 * that URL always reaches the server, and after login Laravel's intended URL keeps the client
 * there. In Safari a later /admin passes this page once more. See docs/migrate-v4/RUNBOOK.md.
 */
class ClearV4AdminRedirect
{
    /** /admin/v4.9.00, /admin/v4.2.02/index.php, … (Request::path() has no leading slash) */
    private const OLD_ADMIN_PATH = '#^admin/v4\.\d+\.\d+(/.*)?$#i';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        if (! preg_match(self::OLD_ADMIN_PATH, $request->path())) {
            return $next($request);
        }

        return response()
            ->view('lara-v4.admin-moved', ['target' => '/admin?v10'])
            ->header('Clear-Site-Data', '"cache"')
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex');
    }
}
