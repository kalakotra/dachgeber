<div class="container dg-plain">
    <h1 class="dg-h1">$Title</h1>
    <% include FormErrors %>
    <form class="dg-steps" method="post" action="$Link" novalidate data-steps data-start="$FirstErrorStep" data-fees="$FeeJson.ATT">
        <% include BotTrap %>
        <ol class="dg-steps__nav" data-steps-nav hidden>
            <li><button type="button">1. <%t App\Registration.Step1 'Mitgliedschaft' %></button></li>
            <li><button type="button">2. <%t App\Registration.Step2 'Kontakt' %></button></li>
            <li><button type="button">3. <%t App\Registration.Step3 'Schlaf-Ort' %></button></li>
            <li><button type="button">4. <%t App\Registration.Step4 'Zahlung' %></button></li>
            <li><button type="button">5. <%t App\Registration.Step5 'Prüfen' %></button></li>
        </ol>
        <div class="row g-4 g-xl-5">
            <div class="col-lg-8">
                <section data-step aria-labelledby="s1">
                    <h2 class="dg-h2-form" id="s1" tabindex="-1"><%t App\Registration.How 'Wie möchten Sie mitmachen?' %></h2>
                    <fieldset>
                        <legend class="visually-hidden"><%t App\Registration.Kind 'Art der Mitgliedschaft' %></legend>
                        <div class="form-check"><input class="form-check-input" type="radio" name="HostOnly" id="HostOnly" value="0"<% if $Chosen('HostOnly', '0') %> checked<% end_if %>><label class="form-check-label" for="HostOnly"><strong><%t App\Registration.Active 'Aktives Mitglied' %></strong><br><%t App\Registration.ActiveText 'Sie nehmen Gäste auf und übernachten selbst bei anderen. Sie bekommen Karte, Verzeichnis und Ausweis.' %></label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="HostOnly" id="HostOnly1" value="1"<% if $Chosen('HostOnly', '1') %> checked<% end_if %>><label class="form-check-label" for="HostOnly1"><strong><%t App\Registration.HostOnly 'Nur-Gastgeber' %></strong><br><%t App\Registration.HostOnlyText 'Sie nehmen Gäste auf, übernachten aber nicht selbst. Kostenlos, ohne Zugang zu den Adressen.' %></label></div>
                    </fieldset>
                    <div data-full-only>
                        <fieldset class="dg-group">
                            <legend class="dg-h3"><%t App\Registration.Adfc 'Sind Sie Vollmitglied im ADFC?' %></legend>
                            <div class="form-check"><input class="form-check-input" type="radio" name="IsAdfc" id="IsAdfc" value="0"<% if $Chosen('IsAdfc', '0') %> checked<% end_if %>><label class="form-check-label" for="IsAdfc"><%t App\Registration.AdfcNo 'Nein, {fee} im Jahr' fee=$SiteConfig.FeeStandard %></label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="IsAdfc" id="IsAdfc1" value="1"<% if $Chosen('IsAdfc', '1') %> checked<% end_if %>><label class="form-check-label" for="IsAdfc1"><%t App\Registration.AdfcYes 'Ja, {fee} im Jahr' fee=$SiteConfig.FeeAdfc %></label></div>
                            <div class="dg-narrow-field" data-adfc-only><% with $Field('AdfcNumber') %><% include FormField %><% end_with %></div>
                        </fieldset>
                        <fieldset class="dg-group">
                            <legend class="dg-h3"><%t App\Registration.When 'Ab wann möchten Sie übernachten?' %></legend>
                            <div class="form-check"><input class="form-check-input" type="radio" name="StartsNow" id="StartsNow" value="0"<% if $Chosen('StartsNow', '0') %> checked<% end_if %>><label class="form-check-label" for="StartsNow"><%t App\Registration.Later 'Ab Januar {year}' year=$NextFeeYear %></label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="StartsNow" id="StartsNow1" value="1"<% if $Chosen('StartsNow', '1') %> checked<% end_if %>><label class="form-check-label" for="StartsNow1"><%t App\Registration.Now 'Sofort nach der Freigabe' %><br><%t App\Registration.NowText 'Der Beitrag für {year} kommt dazu.' year=$FeeYear %></label></div>
                        </fieldset>
                    </div>
                </section>
                <section data-step aria-labelledby="s2">
                    <h2 class="dg-h2-form" id="s2" tabindex="-1"><%t App\Registration.Contact 'Name, Adresse und Kontakt' %></h2>
                    <% include App\\Pages\\FormContact %>
                </section>
                <section data-step aria-labelledby="s3">
                    <h2 class="dg-h2-form" id="s3" tabindex="-1"><%t App\Registration.Sleeping 'Ihr Schlaf-Ort' %></h2>
                    <% include App\\Pages\\FormSleeping %>
                </section>
                <section data-step aria-labelledby="s4">
                    <h2 class="dg-h2-form" id="s4" tabindex="-1"><%t App\Registration.Payment 'Zahlung' %></h2>
                    <p data-host-only hidden><%t App\Registration.NothingToPay 'Als Nur-Gastgeber zahlen Sie nichts.' %></p>
                    <div data-full-only>
                        <fieldset>
                            <legend class="visually-hidden"><%t App\Registration.PaymentKind 'Zahlungsart' %></legend>
                            <% if $SepaAvailable %>
                                <div class="form-check"><input class="form-check-input" type="radio" name="PaymentMethod" id="PaymentMethod" value="sepa"<% if $Chosen('PaymentMethod', 'sepa') %> checked<% end_if %>><label class="form-check-label" for="PaymentMethod"><strong><%t App\Registration.Sepa 'SEPA-Lastschrift' %></strong><br><%t App\Registration.SepaText 'Wir buchen den Beitrag ab und kündigen das vorher per E-Mail an.' %></label></div>
                            <% end_if %>
                            <div class="form-check"><input class="form-check-input" type="radio" name="PaymentMethod" id="PaymentTransfer" value="transfer"<% if $Chosen('PaymentMethod', 'transfer') %> checked<% end_if %>><label class="form-check-label" for="PaymentTransfer"><strong><%t App\Registration.Transfer 'Überweisung' %></strong><br><%t App\Registration.TransferText 'Betrag und Bankverbindung stehen in der E-Mail, die Sie nach der Freigabe bekommen.' %></label></div>
                        </fieldset>
                        <% if $SepaAvailable %><div class="dg-group" data-sepa-only><% include App\\Pages\\FormBank %></div><% end_if %>
                    </div>
                </section>
                <section data-step aria-labelledby="s5">
                    <h2 class="dg-h2-form" id="s5" tabindex="-1"><%t App\Registration.Check 'Prüfen und absenden' %></h2>
                    <dl class="dg-review" data-review hidden></dl>
                    <p><%t App\Registration.Next 'Nach dem Absenden bestätigen Sie Ihre E-Mail-Adresse. Danach prüfen wir den Eintrag und schalten Ihr Konto frei.' %></p>
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="ConsentRules" name="ConsentRules" value="1"<% if $Chosen('ConsentRules', '1') %> checked<% end_if %><% if $FieldError('ConsentRules') %> aria-invalid="true" aria-describedby="ConsentRules-error"<% end_if %>><label class="form-check-label" for="ConsentRules">$SiteConfig.ConsentHtml('ConsentRules').RAW</label><% if $FieldError('ConsentRules') %><p class="dg-error" id="ConsentRules-error">$FieldError('ConsentRules')</p><% end_if %></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="ConsentData" name="ConsentData" value="1"<% if $Chosen('ConsentData', '1') %> checked<% end_if %><% if $FieldError('ConsentData') %> aria-invalid="true" aria-describedby="ConsentData-error"<% end_if %>><label class="form-check-label" for="ConsentData">$SiteConfig.ConsentHtml('ConsentData').RAW</label><% if $FieldError('ConsentData') %><p class="dg-error" id="ConsentData-error">$FieldError('ConsentData')</p><% end_if %></div>
                </section>
                <div class="dg-steps__buttons">
                    <button type="button" class="btn btn-outline-primary" data-back hidden><%t App\Registration.Back 'Zurück' %></button>
                    <button type="button" class="btn btn-primary btn-sign" data-next hidden><%t App\Registration.Continue 'Weiter' %></button>
                    <button type="submit" class="btn btn-primary btn-sign" data-submit><%t App\Registration.Submit 'Anmeldung absenden' %></button>
                </div>
            </div>
            <div class="col-lg-4">
                <aside class="dg-summary" data-summary hidden aria-label="<%t App\Registration.Fee 'Ihr Beitrag' %>">
                    <h2 class="dg-h3"><%t App\Registration.Fee 'Ihr Beitrag' %></h2>
                    <dl data-summary-lines></dl>
                    <p class="dg-summary__total" aria-live="polite"><span><%t App\Registration.FirstPayment 'Erste Zahlung' %></span> <strong data-summary-total></strong></p>
                </aside>
            </div>
        </div>
    </form>
</div>
