<div class="container dg-plain">
    <h1 class="dg-h1"><%t App\Portal.EntryTitle 'Mein Eintrag' %></h1>
    <% if $HasOpenChange %><div class="alert alert-info"><%t App\Portal.Waiting 'Ihre letzte Rückmeldung prüfen wir noch. Sie sehen hier schon die neuen Angaben und können sie weiter ändern.' %></div><% end_if %>
    <% include FormErrors %>
    <form class="dg-form-wide" method="post" action="$Link('eintrag')" novalidate data-toggles>
        <input type="hidden" name="$TokenField.Name" value="$TokenField.Value.ATT">
        <section aria-labelledby="e1"><h2 class="dg-h2-form" id="e1"><%t App\Registration.Contact 'Name, Adresse und Kontakt' %></h2><% include App\\Pages\\FormContact %></section>
        <section aria-labelledby="e2"><h2 class="dg-h2-form" id="e2"><%t App\Registration.Sleeping 'Ihr Schlaf-Ort' %></h2><% include App\\Pages\\FormSleeping %></section>
        <section aria-labelledby="e3">
            <h2 class="dg-h2-form" id="e3"><%t App\Portal.Membership 'Mitgliedschaft und Zahlung' %></h2>
            <fieldset>
                <legend class="dg-h3"><%t App\Registration.Kind 'Art der Mitgliedschaft' %></legend>
                <div class="form-check"><input class="form-check-input" type="radio" name="HostOnly" id="HostOnly" value="0"<% if $Chosen('HostOnly', '0') %> checked<% end_if %>><label class="form-check-label" for="HostOnly"><%t App\Registration.Active 'Aktives Mitglied' %></label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="HostOnly" id="HostOnly1" value="1"<% if $Chosen('HostOnly', '1') %> checked<% end_if %>><label class="form-check-label" for="HostOnly1"><%t App\Registration.HostOnly 'Nur-Gastgeber' %></label></div>
            </fieldset>
            <div data-full-only>
                <fieldset class="dg-group">
                    <legend class="dg-h3"><%t App\Registration.Adfc 'Sind Sie Vollmitglied im ADFC?' %></legend>
                    <div class="form-check"><input class="form-check-input" type="radio" name="IsAdfc" id="IsAdfc" value="0"<% if $Chosen('IsAdfc', '0') %> checked<% end_if %>><label class="form-check-label" for="IsAdfc"><%t App\Portal.No 'Nein' %></label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="IsAdfc" id="IsAdfc1" value="1"<% if $Chosen('IsAdfc', '1') %> checked<% end_if %>><label class="form-check-label" for="IsAdfc1"><%t App\Portal.Yes 'Ja' %></label></div>
                    <div class="dg-narrow-field" data-adfc-only><% with $Field('AdfcNumber') %><% include FormField %><% end_with %></div>
                </fieldset>
                <fieldset class="dg-group">
                    <legend class="dg-h3"><%t App\Registration.PaymentKind 'Zahlungsart' %></legend>
                    <% if $SepaAvailable || $Host.HasMandate %><div class="form-check"><input class="form-check-input" type="radio" name="PaymentMethod" id="PaymentMethod" value="sepa"<% if $Chosen('PaymentMethod', 'sepa') %> checked<% end_if %>><label class="form-check-label" for="PaymentMethod"><%t App\Registration.Sepa 'SEPA-Lastschrift' %><% if $Host.IbanMasked %>, <%t App\Portal.Account 'zurzeit vom Konto {iban}' iban=$Host.IbanMasked %><% end_if %></label></div><% end_if %>
                    <div class="form-check"><input class="form-check-input" type="radio" name="PaymentMethod" id="PaymentTransfer" value="transfer"<% if $Chosen('PaymentMethod', 'transfer') %> checked<% end_if %>><label class="form-check-label" for="PaymentTransfer"><%t App\Registration.Transfer 'Überweisung' %></label></div>
                </fieldset>
                <% if $SepaAvailable %><details class="dg-more" data-sepa-only<% if $FieldError('Iban') || $FieldError('Mandate') || $FieldError('AccountHolder') %> open<% end_if %>><summary><%t App\Portal.NewAccount 'Neues Konto angeben' %></summary><% include App\\Pages\\FormBank %></details><% end_if %>
            </div>
        </section>
        <div class="dg-field dg-group"><label class="form-label" for="Message"><%t App\Portal.Message 'Hinweis an die Redaktion (freiwillig)' %></label><textarea class="form-control" id="Message" name="Message" rows="3" maxlength="2000">$MessageValue</textarea></div>
        <button class="btn btn-primary btn-sign"><%t App\Portal.SendChanges 'Rückmeldung senden' %></button>
    </form>
    <p class="mt-5 mb-0"><a href="/austritt"><%t App\Portal.Leave 'Austreten' %></a></p>
</div>
