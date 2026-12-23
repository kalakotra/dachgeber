<% include App\\Email\\MailHeader %>
<% if $Applied %><p>danke für Ihre Rückmeldung. Diese Angaben sind jetzt geändert: {$Fields}.</p><p><a href="$PortalLink/eintrag">Mein Eintrag ansehen</a></p>
<% else %><p>danke für Ihre Rückmeldung. Wir konnten die Änderungen nicht übernehmen, Ihr Eintrag bleibt wie bisher. Antworten Sie einfach auf diese E-Mail, dann klären wir das.</p><% end_if %>
<% include App\\Email\\MailFooter %>
