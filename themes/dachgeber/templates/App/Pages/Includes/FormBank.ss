<div class="row g-3">
    <div class="col-sm-6"><% with $Field('AccountHolder') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('Iban') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('Bic') %><% include FormField %><% end_with %></div>
</div>
<div class="form-check dg-group">
    <input class="form-check-input" type="checkbox" id="Mandate" name="Mandate" value="1"<% if $FieldError('Mandate') %> aria-invalid="true" aria-describedby="Mandate-error"<% end_if %>>
    <label class="form-check-label" for="Mandate"><%t App\Form.Mandate 'Ich ermächtige {holder}, Beiträge von meinem Konto per Lastschrift einzuziehen, und weise meine Bank an, die Lastschriften einzulösen. Innerhalb von acht Wochen ab dem Belastungsdatum kann ich die Erstattung verlangen. Es gelten die mit meiner Bank vereinbarten Bedingungen.' holder=$SiteConfig.BankHolder %></label>
    <% if $FieldError('Mandate') %><p class="dg-error" id="Mandate-error">$FieldError('Mandate')</p><% end_if %>
</div>
<p class="form-text"><%t App\Form.CreditorId 'Gläubiger-ID: {id}. Die Mandatsreferenz steht in der Ankündigung vor der ersten Lastschrift.' id=$SiteConfig.SepaCreditorId %></p>
