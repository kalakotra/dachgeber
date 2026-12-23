<div class="row g-3">
    <div class="col-sm-6"><% with $Field('PlacesHouse') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('PlacesGarden') %><% include FormField %><% end_with %></div>
</div>
<fieldset class="dg-group">
    <legend class="dg-h3"><%t App\Form.Features 'Was Gäste vorfinden' %></legend>
    <div class="row gx-4 gy-0">
        <% loop $FeatureOptions %>
            <div class="col-sm-6 col-lg-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-$Code" name="Features[]" value="$Code"<% if $Checked %> checked<% end_if %>><label class="form-check-label" for="f-$Code">$Label</label></div></div>
        <% end_loop %>
    </div>
</fieldset>
<% with $Field('Notes') %><% include FormField %><% end_with %>
<div class="dg-group" data-pin data-url="$Link('punkt')" data-tiles="$SiteConfig.MapTileUrl.ATT">
    <h3 class="dg-h3"><%t App\Form.PinTitle 'Ihr Punkt auf der Karte' %></h3>
    <p><%t App\Form.PinText 'Wir setzen den Punkt aus Ihrer Adresse. Nur aktive Mitglieder sehen ihn.' %></p>
    <div data-pin-ui hidden>
        <p class="form-text"><%t App\Form.PinPrivacy 'Beim Öffnen der Karte gehen Ihre IP-Adresse und die eingegebene Adresse an OpenStreetMap.' %></p>
        <button type="button" class="btn btn-outline-primary" data-pin-open><%t App\Form.PinOpen 'Punkt auf der Karte prüfen' %></button>
        <p class="mt-3 mb-2" data-pin-status role="status"></p>
        <div class="dg-pin-map" data-pin-map hidden></div>
    </div>
    <details class="dg-more"<% if $FieldError('Latitude') || $FieldError('Longitude') %> open<% end_if %>>
        <summary><%t App\Form.PinManual 'Koordinaten von Hand eingeben' %></summary>
        <div class="row g-3">
            <div class="col-sm-6"><% with $Field('Latitude') %><% include FormField %><% end_with %></div>
            <div class="col-sm-6"><% with $Field('Longitude') %><% include FormField %><% end_with %></div>
        </div>
    </details>
</div>
