<div class="container dg-plain">
    <% if $View == 'sent' %>
        <h1 class="dg-h1"><%t App\Registration.SentTitle 'Fast geschafft' %></h1>
        <div class="dg-prose">
            <% if $MailFailed %>
                <p><%t App\Registration.MailFailed 'Ihre Anmeldung ist gespeichert, aber die E-Mail an {email} ging nicht raus. Bitte schreiben Sie uns über das Kontaktformular.' email=$Email %></p>
            <% else %>
                <p><%t App\Registration.SentText 'Wir haben eine E-Mail an {email} geschickt. Bitte öffnen Sie den Link darin und bestätigen Sie Ihre Adresse. Erst dann kommt Ihre Anmeldung bei uns an.' email=$Email %></p>
                <p><%t App\Registration.SentSpam 'Nichts angekommen? Schauen Sie bitte auch in den Spam-Ordner.' %></p>
            <% end_if %>
        </div>
    <% else_if $View == 'confirm' %>
        <h1 class="dg-h1"><%t App\Registration.ConfirmTitle 'E-Mail-Adresse bestätigen' %></h1>
        <p><%t App\Registration.ConfirmText 'Ist {email} Ihre Adresse?' email=$Email %></p>
        <form method="post" action="$ConfirmLink"><input type="hidden" name="$TokenField.Name" value="$TokenField.Value.ATT"><button class="btn btn-primary btn-sign"><%t App\Registration.ConfirmButton 'Adresse bestätigen' %></button></form>
    <% else_if $View == 'confirmed' %>
        <h1 class="dg-h1"><%t App\Registration.DoneTitle 'Danke, Ihre Anmeldung ist da' %></h1>
        <div class="dg-prose"><p><%t App\Registration.DoneText 'Wir prüfen Ihren Eintrag und schalten Ihr Konto frei. Das macht in der Regel eine einzelne Person, es kann also etwas dauern. Sie bekommen dann eine E-Mail mit dem Link zu Ihrem Konto.' %></p></div>
    <% else %>
        <h1 class="dg-h1"><%t App\Registration.InvalidTitle 'Dieser Link gilt nicht mehr' %></h1>
        <div class="dg-prose"><p><%t App\Registration.InvalidText 'Entweder ist Ihre Anmeldung schon bearbeitet oder der Link ist älter als 14 Tage. Sie können sich einfach noch einmal anmelden.' %></p><p><a href="$Link"><%t App\Registration.Again 'Zur Anmeldung' %></a></p></div>
    <% end_if %>
</div>
