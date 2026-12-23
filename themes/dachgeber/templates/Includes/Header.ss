<header class="dg-header">
    <nav class="navbar navbar-expand-xl" aria-label="<%t App\Header.MainNav 'Hauptnavigation' %>">
        <div class="container">
            <a class="navbar-brand" href="$BaseHref" aria-label="DACHGEBER, <%t App\Header.Home 'Startseite' %>">
                <img src="$resourceURL('themes/dachgeber/images/logo.svg')" alt="DACHGEBER" width="222" height="52">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mainnav" aria-controls="mainnav" aria-label="<%t App\Header.OpenMenu 'Menü öffnen' %>">
                <svg width="24" height="24" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"></path></svg>
            </button>
            <div class="offcanvas offcanvas-end" tabindex="-1" id="mainnav" aria-labelledby="mainnav-title">
                <div class="offcanvas-header">
                    <p class="offcanvas-title" id="mainnav-title"><%t App\Header.Menu 'Menü' %></p>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<%t App\Header.CloseMenu 'Menü schließen' %>"></button>
                </div>
                <div class="offcanvas-body">
                    <ul class="navbar-nav ms-auto">
                        <% loop $Menu(1) %>
                            <li class="nav-item"><a class="nav-link<% if $LinkingMode != 'link' %> active<% end_if %>" href="$Link"<% if $LinkingMode == 'current' %> aria-current="page"<% end_if %>>$MenuTitle</a></li>
                        <% end_loop %>
                    </ul>
                    <div class="dg-header__actions">
                        <% if $PortalLink %><a class="btn btn-outline-primary" href="$PortalLink"><% if $IsLoggedIn %><%t App\Header.Portal 'Mitgliederbereich' %><% else %><%t App\Header.Login 'Login für Mitglieder' %><% end_if %></a><% end_if %>
                        <% if $RegistrationLink && not $IsLoggedIn %><a class="btn btn-primary" href="$RegistrationLink"><%t App\Header.Join 'Mitglied werden' %></a><% end_if %>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</header>
