<!doctype html>
<html lang="$ContentLocale">
<head>
    <% base_tag %>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>$Title, $SiteConfig.Title</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="$resourceURL('themes/dachgeber/images/favicon.svg')" type="image/svg+xml">
    <link rel="stylesheet" href="$Vite('app/client/src/scss/app.scss')">
</head>
<body class="dg-login">
    <main id="main">
        <a class="dg-login__logo" href="$AbsoluteBaseURL"><img src="$resourceURL('themes/dachgeber/images/logo.svg')" alt="DACHGEBER, <%t App\Header.Home 'Startseite' %>" width="222" height="52"></a>
        <div class="dg-login__box">
            <h1 class="dg-h2-form">$Title</h1>
            <% if $Message %><p class="alert <% if $MessageType == 'good' || $AlertType == 'success' %>alert-success<% else_if $MessageType == 'bad' || $AlertType == 'danger' %>alert-danger<% else %>alert-info<% end_if %>" role="status">$Message</p><% end_if %>
            <% if $Content && $Content != $Message %><div class="mb-3">$Content</div><% end_if %>
            <div class="dg-userform">$Form</div>
        </div>
        <p class="mt-4 mb-0"><a href="/rueckmeldung"><%t App\Login.NoPassword 'Mitglied, aber noch kein Passwort?' %></a></p>
    </main>
</body>
</html>
