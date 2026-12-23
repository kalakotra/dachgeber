<!doctype html>
<html lang="$ContentLocale">
<head>
    <% base_tag %>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <% include SeoHead %>
    <link rel="icon" href="$resourceURL('themes/dachgeber/images/favicon.svg')" type="image/svg+xml">
    <link rel="icon" href="$resourceURL('themes/dachgeber/images/favicon-32.png')" sizes="32x32" type="image/png">
    <link rel="apple-touch-icon" href="$resourceURL('themes/dachgeber/images/apple-touch-icon.png')">
    <link rel="preload" href="$Vite('node_modules/@fontsource-variable/overpass/files/overpass-latin-wght-normal.woff2')" as="font" type="font/woff2" crossorigin>
    $ViteClient.RAW
    <link rel="stylesheet" href="$Vite('app/client/src/scss/app.scss')">
    <script>document.documentElement.classList.add('js')</script>
    <script type="module" src="$Vite('app/client/src/js/app.js')" onerror="document.documentElement.classList.remove('js')"></script>
</head>
<body>
    <a class="dg-skip visually-hidden-focusable" href="$SkipLink"><%t App\Page.SkipLink 'Zum Inhalt springen' %></a>
    <% include Header %>
    <main id="main" tabindex="-1">
        <% if $URLSegment != 'home' && $ClassName != 'App\Pages\PortalPage' %><% include Breadcrumbs %><% end_if %>
        $Layout
    </main>
    <% include Footer %>
</body>
</html>
