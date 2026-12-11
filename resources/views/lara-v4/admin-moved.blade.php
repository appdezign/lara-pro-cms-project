{{--
    The old CMS v4 admin path (App\Http\Middleware\ClearV4AdminRedirect). The response carries
    Clear-Site-Data: "cache", which drops the browser's stored 301 from /admin to this path
    (Chrome, Firefox; not Safari). The script continues to /admin?v10, a URL no 301 was stored
    for. Should the browser still come back here within a few seconds in the same tab, it stops
    and shows what to do instead (no endless loop).
    The v4 sites are Dutch, so the page is too.
--}}
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Het beheer is vernieuwd</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #222; background: #f5f5f5; margin: 0; }
        main { max-width: 32rem; margin: 15vh auto 0; padding: 2rem; background: #fff; border-radius: .5rem; box-shadow: 0 1px 3px rgba(0, 0, 0, .1); }
        h1 { font-size: 1.4rem; margin: 0 0 1rem; }
        p { line-height: 1.5; }
        a.button { display: inline-block; padding: .6rem 1.2rem; background: #222; color: #fff; text-decoration: none; border-radius: .3rem; }
        #stuck { display: none; }
        .is-stuck #moving { display: none; }
        .is-stuck #stuck { display: block; }
    </style>
</head>
<body>
<main>
    <h1>Het beheer is vernieuwd</h1>
    <div id="moving">
        <p>Deze website heeft een nieuw beheer. U wordt doorgestuurd.</p>
    </div>
    <div id="stuck">
        <p>Uw browser onthoudt nog het adres van het oude beheer. Open het beheer via de knop hieronder. Komt u daarna weer op deze pagina, open het beheer dan in een privévenster of wis de cache van uw browser.</p>
    </div>
    <p><a class="button" href="{{ $target }}">Naar het beheer</a></p>
</main>
<script>
    (function () {
        var key = 'lara-v4-admin-moved';
        var now = Date.now();
        var stuck = false;
        try { stuck = now - Number(sessionStorage.getItem(key) || 0) < 10000; sessionStorage.setItem(key, String(now)); } catch (e) { stuck = false; }
        if (stuck) {
            document.documentElement.className = 'is-stuck';
            return;
        }
        setTimeout(function () { location.replace(@json($target)); }, 1000);
    })();
</script>
</body>
</html>
