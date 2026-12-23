<% include App\\Email\\MailHeader %>
<p>Ihr Eintrag im DACHGEBER ist freigegeben. Ihre DG-Nummer ist <strong>$Host.Number</strong>.</p>
<p>Legen Sie jetzt Ihr Passwort fest:</p>
<p><a href="$PasswordLink" style="display:inline-block;background:#00693E;color:#ffffff;padding:12px 22px;font-weight:bold;text-decoration:none">Passwort festlegen</a></p>
<% if $Host.HostOnly %><p>Als Nur-Gastgeber zahlen Sie nichts. Unter „Mein Eintrag“ können Sie Ihre Angaben ändern.</p>
<% else %>
<p><% if $HasAccessNow %>Danach sehen Sie die Schlaf-Orte der anderen auf der Karte und können Ihren Mitgliedsausweis herunterladen.<% else %>Ihr Zugang zu den Adressen beginnt am {$AccessFrom}. Ihr eigener Eintrag ist ab sofort sichtbar.<% end_if %></p>
<% if $Lines.exists %><p><strong>Ihr Beitrag</strong></p><table style="border-collapse:collapse"><% loop $Lines %><tr><td style="padding:4px 24px 4px 0">$Label</td><td style="text-align:right">$Amount</td></tr><% end_loop %><tr><td style="padding:4px 24px 4px 0"><strong>Zusammen</strong></td><td style="text-align:right"><strong>$Total</strong></td></tr></table>
<% if $Host.HasMandate %><p>Wir buchen den Betrag vom Konto $Host.IbanMasked ab und kündigen das vorher per E-Mail an.</p>
<% else %><p>Bitte überweisen Sie den Betrag auf dieses Konto:</p><p>$Config.BankHolder<br>IBAN $Config.BankIban<br>BIC $Config.BankBic<br>Verwendungszweck: DG-Nr. $Host.Number, $Host.FullName</p><% end_if %><% end_if %><% end_if %>
<% include App\\Email\\MailFooter %>
