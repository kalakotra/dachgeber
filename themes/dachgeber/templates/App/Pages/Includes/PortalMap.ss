<div class="dg-portal-map">
    <section class="dg-portal-map__list" aria-label="<%t App\Portal.SearchLabel 'Suche und Ergebnisse' %>">
        <h1 class="dg-h1-portal"><%t App\Portal.MapTitle 'Schlaf-Orte finden' %></h1>
        <form method="get" action="$Link" role="search">
            <div class="row g-2">
                <div class="col-7"><label class="form-label" for="ort-feld"><%t App\Portal.Place 'Ort oder PLZ' %></label><input class="form-control" id="ort-feld" name="ort" value="$SearchPlace.ATT" maxlength="80" autocomplete="off"></div>
                <div class="col-5"><label class="form-label" for="umkreis"><%t App\Portal.Radius 'Umkreis' %></label><select class="form-select" id="umkreis" name="umkreis"><% loop $RadiusOptions %><option value="$Km"<% if $Selected %> selected<% end_if %>>$Km km</option><% end_loop %></select></div>
            </div>
            <fieldset class="mt-3">
                <legend class="form-label"><%t App\Portal.Need 'Was Sie brauchen' %></legend>
                <div class="row gx-3 gy-0">
                    <div class="col-sm-6"><div class="form-check"><input class="form-check-input" type="checkbox" id="garten" name="garten" value="1"<% if $GardenChecked %> checked<% end_if %>><label class="form-check-label" for="garten"><%t App\Portal.Garden 'Zelt im Garten' %></label></div></div>
                    <% loop $FilterOptions %><div class="col-sm-6"><div class="form-check"><input class="form-check-input" type="checkbox" id="s-$Code" name="f[]" value="$Code"<% if $Checked %> checked<% end_if %>><label class="form-check-label" for="s-$Code">$Label</label></div></div><% end_loop %>
                </div>
            </fieldset>
            <button class="btn btn-primary mt-3"><%t App\Portal.Search 'Suchen' %></button>
        </form>
        <% with $Results %>
            <p class="dg-count" role="status"><% if $Up.PlaceUnknown %><%t App\Portal.Unknown 'Diesen Ort kennen wir nicht. Bitte prüfen Sie die Schreibweise oder suchen Sie nach der PLZ.' %><% else_if $Total == 0 %><%t App\Portal.None 'Kein Schlaf-Ort passt. Nehmen Sie ein Merkmal heraus oder vergrößern Sie den Umkreis.' %><% else_if $Total == 1 %><%t App\Portal.One '1 Schlaf-Ort' %><% else %><%t App\Portal.Many '{count} Schlaf-Orte' count=$Total %><% end_if %></p>
            <ul class="dg-results">
                <% loop $Items %><li><a href="$Link" data-entry="$ID"<% if $Current %> aria-current="true"<% end_if %>><strong>$Postal $Place</strong><% if $Km %><span>$Km</span><% end_if %><span class="dg-results__beds">$Beds</span></a></li><% end_loop %>
            </ul>
            <% if $PrevLink || $NextLink %>
                <nav class="dg-pager" aria-label="<%t App\Portal.Pages 'Seiten' %>">
                    <% if $PrevLink %><a href="$PrevLink"><%t App\Portal.Prev 'Zurück' %></a><% end_if %>
                    <span><%t App\Portal.PageOf 'Seite {page} von {pages}' page=$Page pages=$Pages %></span>
                    <% if $NextLink %><a href="$NextLink"><%t App\Portal.Next 'Weiter' %></a><% end_if %>
                </nav>
            <% end_if %>
        <% end_with %>
    </section>
    <section class="dg-portal-map__map" aria-label="<%t App\Portal.Map 'Karte' %>" data-map data-points="$DataLink.ATT" data-entry-url="$Link('ort')" data-tiles="$TileUrl.ATT">
        <div class="dg-map-canvas" data-map-canvas></div>
        <div class="dg-map-consent" data-map-consent hidden>
            <p><%t App\Portal.Consent 'Die Karte kommt von OpenStreetMap. Beim Laden erfährt der Dienst Ihre IP-Adresse und den Ausschnitt, den Sie ansehen.' %></p>
            <button type="button" class="btn btn-primary" data-map-load><%t App\Portal.LoadMap 'Karte laden' %></button>
            <div class="form-check mt-3"><input class="form-check-input" type="checkbox" id="map-remember" data-map-remember><label class="form-check-label" for="map-remember"><%t App\Portal.Remember 'Auf diesem Gerät immer laden' %></label></div>
        </div>
        <noscript><p class="dg-map-consent"><%t App\Portal.NoScript 'Die Karte braucht JavaScript. Die Liste funktioniert auch ohne.' %></p></noscript>
        <article class="dg-card" id="ort" tabindex="-1" aria-live="polite" data-card<% if not $Selected %> hidden<% end_if %>>
            <button type="button" class="btn-close dg-card__close" data-card-close aria-label="<%t App\Portal.Close 'Schließen' %>" hidden></button>
            <div data-card-body><% if $Selected %><% with $Selected %><% include App\\Pages\\HostCard %><% end_with %><% end_if %></div>
        </article>
    </section>
</div>
