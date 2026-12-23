<div class="row g-3">
    <div class="col-sm-6"><% with $Field('Salutation') %><% include FormField %><% end_with %></div><div class="w-100 m-0"></div>
    <div class="col-sm-6"><% with $Field('FirstName') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('Surname') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('Street') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('District') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('PostalCode') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('City') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('Region') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('Country') %><% include FormField %><% end_with %></div>
</div>
<h3 class="dg-h3 dg-group"><%t App\Form.ReachYou 'So erreichen wir Sie' %></h3>
<div class="row g-3"><div class="col-sm-6"><% with $Field('EmailPrivate') %><% include FormField %><% end_with %></div></div>
<h3 class="dg-h3 dg-group"><%t App\Form.ReachMembers 'So erreichen Mitglieder Sie' %></h3>
<div class="row g-3">
    <div class="col-sm-6"><% with $Field('Phone') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('Mobile') %><% include FormField %><% end_with %></div>
    <div class="col-sm-6"><% with $Field('EmailPublic') %><% include FormField %><% end_with %></div>
</div>
<div data-full-only>
    <h3 class="dg-h3 dg-group" id="Persons"><%t App\Form.Persons 'Wer aus Ihrem Haushalt fährt mit?' %></h3>
    <p><%t App\Form.PersonsText 'Bis zu sechs weitere Personen stehen mit auf Ihrem Ausweis.' %></p>
    <% if $FieldError('Persons') %><p class="dg-error">$FieldError('Persons')</p><% end_if %>
    <details class="dg-more"<% if $HasPersons %> open<% end_if %>>
        <summary><%t App\Form.PersonsAdd 'Personen hinzufügen' %></summary>
        <% loop $PersonRows %>
            <div class="row g-3 mb-2">
                <div class="col-sm-6"><label class="form-label" for="p$Index-first"><%t App\Form.PersonFirst 'Vorname, Person {no}' no=$No %></label><input class="form-control" id="p$Index-first" name="Persons[$Index][FirstName]" value="$FirstName.ATT" maxlength="80" autocomplete="off"></div>
                <div class="col-sm-6"><label class="form-label" for="p$Index-last"><%t App\Form.PersonLast 'Nachname, Person {no}' no=$No %></label><input class="form-control" id="p$Index-last" name="Persons[$Index][Surname]" value="$Surname.ATT" maxlength="80" autocomplete="off"></div>
            </div>
        <% end_loop %>
    </details>
</div>
