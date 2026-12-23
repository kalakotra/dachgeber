<html><head><style>body{font-family:dejavusanscondensed;color:#1B2B25;font-size:9pt}.c{border:.4mm solid #0C3B29;width:120mm;border-collapse:collapse}.t{background-color:#0C3B29;color:#fff;padding:4mm 5mm;font-size:15pt;font-weight:bold}.b{padding:4mm 5mm}</style></head><body>
<table class="c"><tr><td class="t">DACHGEBER Mitgliedsausweis $Year</td></tr><tr><td class="b">
<p style="font-size:13pt;margin:0 0 2mm"><b>$Host.FullName</b></p>
<p style="margin:0 0 3mm">$Host.PostalCode $Host.City<br>DG-Nummer <b>$Host.Number</b></p>
<% if $Persons.exists %><p style="margin:0 0 3mm">Gilt auch für: <% loop $Persons %>$Title<% if not $IsLast %>, <% end_if %><% end_loop %></p><% end_if %>
<p style="margin:0;font-size:8pt">Gültig bis 31.12.{$Year}. Bitte dem Gastgeber zeigen.</p></td></tr></table>
<p style="font-size:8pt;margin-top:6mm">Tipp: Ausschneiden oder auf dem Smartphone speichern.</p></body></html>
