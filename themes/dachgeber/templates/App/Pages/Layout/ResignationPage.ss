<div class="container dg-plain">
    <h1 class="dg-h1">$Title</h1>
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6"><div class="dg-prose">$Content</div></div>
        <div class="col-lg-6">
            <% include FormErrors %>
            <form method="post" action="$Link" novalidate>
                <% include BotTrap %>
                <div class="dg-field"><label class="form-label" for="Number"><%t App\Access.Number 'DG-Nummer' %></label><input class="form-control" id="Number" name="Number" inputmode="numeric" maxlength="5" autocomplete="off" value="$Value('Number').ATT" aria-describedby="Number-hint"<% if $FieldError('Number') %> aria-invalid="true"<% end_if %>><p class="form-text" id="Number-hint"><%t App\Access.NumberHint 'Steht auf Ihrem Mitgliedsausweis und im Verzeichnis' %></p></div>
                <div class="dg-field"><label class="form-label" for="Name"><%t App\Resignation.Name 'Vor- und Nachname' %></label><input class="form-control" id="Name" name="Name" maxlength="160" autocomplete="name" value="$Value('Name').ATT"<% if $FieldError('Name') %> aria-invalid="true"<% end_if %>></div>
                <div class="dg-field"><label class="form-label" for="Email"><%t App\Resignation.Email 'E-Mail für die Bestätigung' %></label><input class="form-control" type="email" id="Email" name="Email" maxlength="254" autocomplete="email" value="$Value('Email').ATT"<% if $FieldError('Email') %> aria-invalid="true"<% end_if %>></div>
                <div class="dg-field"><label class="form-label" for="Message"><%t App\Resignation.Message 'Nachricht (freiwillig)' %></label><textarea class="form-control" id="Message" name="Message" rows="4" maxlength="2000">$Value('Message')</textarea></div>
                <button class="btn btn-primary btn-sign"><%t App\Resignation.Submit 'Jetzt austreten' %></button>
            </form>
        </div>
    </div>
</div>
