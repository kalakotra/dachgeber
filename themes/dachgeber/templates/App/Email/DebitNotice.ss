<% include App\\Email\\MailHeader %>
<p>wir buchen Ihren DACHGEBER-Beitrag am <strong>$CollectOn</strong> ab: <strong>$Amount</strong> vom Konto {$Iban}.</p>
<p>Mandatsreferenz: $Mandate<br>Gläubiger-ID: $CreditorId</p>
<p>Stimmt etwas nicht? Antworten Sie bitte rechtzeitig auf diese E-Mail.</p>
<% include App\\Email\\MailFooter %>
