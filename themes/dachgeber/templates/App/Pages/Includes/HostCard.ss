<h2 class="dg-card__name">$FullName</h2>
<p>$Street<br>$PostalCode $City<% if $District %>, $District<% end_if %><% if $Country != 'DE' %><br>$CountryName<% end_if %></p>
<p class="mb-1"><strong>$Beds</strong></p>
<% if $FeatureText %><p class="mb-1">$FeatureText</p><% end_if %>
<% if $Notes %><p class="mb-1">$Notes</p><% end_if %>
<% if $HostOnly %><p class="mb-1"><%t App\Portal.HostOnly 'Nur-Gastgeber' %></p><% end_if %>
<ul class="dg-card__contact">
    <% loop $PhoneList %><li><a class="btn btn-primary" href="$Href.ATT"><%t App\Portal.Call 'Anrufen: {number}' number=$Label %></a></li><% end_loop %>
    <% if $EmailPublic %><li><a class="btn btn-outline-primary" href="mailto:$EmailPublic.ATT"><%t App\Portal.Mail 'E-Mail schreiben' %></a></li><% end_if %>
</ul>
<p class="dg-card__note"><%t App\Portal.AskFirst 'Bitte spätestens einen Tag vorher anfragen. DG-Nr. {number}' number=$Number %></p>
