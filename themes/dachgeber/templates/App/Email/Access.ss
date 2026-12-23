<% include App\\Email\\MailHeader %>
<p>hier ist der Link, mit dem Sie Ihr Passwort für den Mitgliederbereich festlegen:</p>
<p><a href="$PasswordLink" style="display:inline-block;background:#00693E;color:#ffffff;padding:12px 22px;font-weight:bold;text-decoration:none">Passwort festlegen</a></p>
<p>Dort finden Sie Ihren Eintrag<% if not $Host.HostOnly %>, die Karte mit den Schlaf-Orten und Ihren Mitgliedsausweis<% end_if %>. Ihre DG-Nummer ist {$Host.Number}.</p>
<p>Der Link gilt nur kurze Zeit. Einen neuen bekommen Sie jederzeit über „Rückmeldung“ auf unserer Website.</p>
<% include App\\Email\\MailFooter %>
