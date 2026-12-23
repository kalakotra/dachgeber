<div class="dg-portal-nav">
    <nav class="container" aria-label="<%t App\Portal.Nav 'Mitgliederbereich' %>">
        <ul class="list-unstyled mb-0">
            <li><a href="$Link"<% if $Section == 'map' || $Section == 'locked' %> aria-current="page"<% end_if %>><%t App\Portal.NavMap 'Schlaf-Orte' %></a></li>
            <% if $Host %>
                <li><a href="$Link('eintrag')"<% if $Section == 'entry' %> aria-current="page"<% end_if %>><%t App\Portal.EntryTitle 'Mein Eintrag' %></a></li>
                <li><a href="$Link('downloads')"<% if $Section == 'downloads' %> aria-current="page"<% end_if %>><%t App\Portal.NavDownloads 'Downloads und Ausweis' %></a></li>
                <li><a href="$Link('beitrag')"<% if $Section == 'fees' %> aria-current="page"<% end_if %>><%t App\Portal.NavFees 'Beitrag' %></a></li>
            <% end_if %>
            <li><a href="$LogoutLink"><%t App\Portal.Logout 'Abmelden' %></a></li>
        </ul>
    </nav>
</div>
<% if $Flash %><div class="container pt-4"><div class="alert alert-success mb-0" role="status">$Flash.Message</div></div><% end_if %>
<% if $Section == 'map' %>
    <% include App\\Pages\\PortalMap %>
<% else_if $Section == 'entry' %>
    <% include App\\Pages\\PortalEntry %>
<% else_if $Section == 'downloads' %>
    <div class="container dg-plain">
        <h1 class="dg-h1"><%t App\Portal.NavDownloads 'Downloads und Ausweis' %></h1>
        <% if $CanSeeDirectory %>
            <% if $Edition %>
                <p class="dg-lead"><%t App\Portal.EditionInfo 'Ausgabe {title} vom {date} mit {count} Schlaf-Orten' title=$Edition.Title date=$Edition.BuiltAt.Format('dd.MM.y') count=$Edition.Entries %></p>
                <ul class="dg-downloads">
                    <li><a href="$Link('datei')/pdf"><%t App\Portal.Pdf 'Verzeichnis als PDF' %></a><span><%t App\Portal.PdfText 'Alle Schlaf-Orte zum Mitnehmen und Drucken' %></span></li>
                    <li><a href="$Link('datei')/gpx"><%t App\Portal.Gpx 'Punkte als GPX' %></a><span><%t App\Portal.GpxText 'Für Fahrrad-Navis' %></span></li>
                    <li><a href="$Link('datei')/kmz"><%t App\Portal.Kmz 'Punkte als KMZ' %></a><span><%t App\Portal.KmzText 'Für Google Earth und Smartphone-Apps' %></span></li>
                    <% if $Host.HasDirectoryAccess %><li><a href="$Link('ausweis')"><%t App\Portal.Card 'Mein Mitgliedsausweis' %></a><span><%t App\Portal.CardText 'PDF mit allen Personen aus Ihrem Haushalt' %></span></li><% end_if %>
                </ul>
                <p class="mb-0"><%t App\Portal.Confidential 'Bitte geben Sie die Dateien nicht weiter. Sie enthalten die Adressen aller Mitglieder.' %></p>
            <% else %>
                <p><%t App\Portal.NoEdition 'Die erste Ausgabe ist noch nicht erstellt. Die Karte zeigt schon alle Schlaf-Orte.' %></p>
                <% if $Host.HasDirectoryAccess %><p><a href="$Link('ausweis')"><%t App\Portal.Card 'Mein Mitgliedsausweis' %></a></p><% end_if %>
            <% end_if %>
        <% else %>
            <% include App\\Pages\\PortalLocked %>
        <% end_if %>
    </div>
<% else_if $Section == 'fees' %>
    <div class="container dg-plain">
        <h1 class="dg-h1"><%t App\Portal.NavFees 'Beitrag' %></h1>
        <% if $Dues.exists %>
            <div class="table-responsive"><table class="table"><thead><tr><th scope="col"><%t App\Portal.Fee 'Beitrag' %></th><th scope="col"><%t App\Portal.Amount 'Betrag' %></th><th scope="col"><%t App\Portal.State 'Stand' %></th></tr></thead><tbody><% loop $Dues %><tr><td>$Label</td><td>$Amount</td><td>$StatusLabel<% if $PaidOn %>, $PaidOn.Format('dd.MM.y')<% end_if %></td></tr><% end_loop %></tbody></table></div>
            <% if $HasUnpaid %>
                <% if $Host.HasMandate %><p><%t App\Portal.WillDebit 'Offene Beiträge buchen wir vom Konto {iban} ab. Sie bekommen vorher eine E-Mail mit Betrag und Datum.' iban=$Host.IbanMasked %></p>
                <% else_if $SiteConfig.BankIban %>
                    <h2 class="dg-h3 mt-4"><%t App\Portal.TransferTitle 'So überweisen Sie' %></h2>
                    <dl class="dg-review"><div><dt><%t App\Portal.Holder 'Kontoinhaber' %></dt><dd>$SiteConfig.BankHolder</dd></div><div><dt>IBAN</dt><dd>$SiteConfig.BankIban</dd></div><div><dt>BIC</dt><dd>$SiteConfig.BankBic</dd></div><div><dt><%t App\Portal.Reference 'Verwendungszweck' %></dt><dd>DG-Nr. $Host.Number, $Host.FullName</dd></div></dl>
                <% end_if %>
            <% end_if %>
        <% else %>
            <p><% if $Host.HostOnly %><%t App\Registration.NothingToPay 'Als Nur-Gastgeber zahlen Sie nichts.' %><% else %><%t App\Portal.NoDues 'Es sind noch keine Beiträge eingetragen.' %><% end_if %></p>
        <% end_if %>
    </div>
<% else %>
    <div class="container dg-plain">
        <h1 class="dg-h1"><%t App\Portal.MapTitle 'Schlaf-Orte finden' %></h1>
        <% include App\\Pages\\PortalLocked %>
    </div>
<% end_if %>
