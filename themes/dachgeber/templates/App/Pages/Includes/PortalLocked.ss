<div class="dg-prose">
    <% if not $Host %>
        <p><%t App\Portal.NoHost 'Zu diesem Konto gehört kein Eintrag im DACHGEBER.' %></p>
    <% else_if $IsSuspended %>
        <p><%t App\Portal.Suspended 'Ihr Zugang ist zurzeit gesperrt. Bitte melden Sie sich über das Kontaktformular.' %></p>
    <% else_if $Host.HostOnly %>
        <p><%t App\Portal.HostOnlyLocked 'Als Nur-Gastgeber sehen Sie die Adressen der anderen nicht. Möchten Sie selbst übernachten? Stellen Sie Ihre Mitgliedschaft unter „Mein Eintrag“ um.' %></p>
        <p><a href="/mitglieder/eintrag"><%t App\Access.ToEntry 'Zu meinem Eintrag' %></a></p>
    <% else %>
        <p><%t App\Portal.NotYet 'Ihr Zugang zu den Adressen beginnt am {date}. Ihr eigener Eintrag ist schon sichtbar, Sie können also bereits Anfragen bekommen.' date=$Host.AccessFrom.Format('dd.MM.y') %></p>
    <% end_if %>
</div>
