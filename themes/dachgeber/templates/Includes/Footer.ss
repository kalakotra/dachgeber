<footer class="dg-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <img src="$resourceURL('themes/dachgeber/images/logo-light.svg')" alt="DACHGEBER" width="222" height="52" loading="lazy">
                <% if $SiteConfig.FooterText %><p class="mt-3">$SiteConfig.FooterText</p><% end_if %>
                <address class="mb-0">
                    <% if $SiteConfig.OwnerName %>$SiteConfig.OwnerName<br>$SiteConfig.Street<br>$SiteConfig.PostalCode $SiteConfig.City<br><% end_if %>
                    <% if $SiteConfig.ContactPhone %><a href="tel:$SiteConfig.ContactPhone.ATT">$SiteConfig.ContactPhone</a><% end_if %>
                </address>
            </div>
            <nav class="col-sm-6 col-lg-3" aria-label="<%t App\Footer.Membership 'Mitgliedschaft' %>">
                <p class="dg-footer__title"><%t App\Footer.Membership 'Mitgliedschaft' %></p>
                <ul class="list-unstyled mb-0"><% loop $FooterPages('mitgliedschaft') %><li><a href="$Link">$MenuTitle</a></li><% end_loop %></ul>
            </nav>
            <nav class="col-sm-6 col-lg-3" aria-label="<%t App\Footer.Project 'Das Projekt' %>">
                <p class="dg-footer__title"><%t App\Footer.Project 'Das Projekt' %></p>
                <ul class="list-unstyled mb-0"><% loop $FooterPages('projekt') %><li><a href="$Link">$MenuTitle</a></li><% end_loop %></ul>
            </nav>
            <nav class="col-sm-6 col-lg-3" aria-label="<%t App\Footer.Legal 'Rechtliches' %>">
                <p class="dg-footer__title"><%t App\Footer.Legal 'Rechtliches' %></p>
                <ul class="list-unstyled mb-0"><% loop $FooterPages('rechtliches') %><li><a href="$Link">$MenuTitle</a></li><% end_loop %></ul>
            </nav>
        </div>
    </div>
</footer>
