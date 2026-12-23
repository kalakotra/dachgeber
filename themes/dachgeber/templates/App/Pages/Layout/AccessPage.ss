<div class="container dg-plain">
    <h1 class="dg-h1">$Title</h1>
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6"><div class="dg-prose">$Content<p><a class="btn btn-outline-primary" href="$PortalLink<% if $IsLoggedIn %>/eintrag<% end_if %>"><% if $IsLoggedIn %><%t App\Access.ToEntry 'Zu meinem Eintrag' %><% else %><%t App\Access.Login 'Zum Login' %><% end_if %></a></p></div></div>
        <div class="col-lg-6">
            <h2 class="dg-h2-form"><%t App\Access.Title 'Noch kein Passwort?' %></h2>
            <p><%t App\Access.Text 'Fordern Sie Ihren Zugang an. Die E-Mail-Adresse muss die sein, die wir von Ihnen haben.' %></p>
            <% include FormErrors %>
            <form method="post" action="$Link" novalidate>
                <% include BotTrap %>
                <div class="dg-field"><label class="form-label" for="Number"><%t App\Access.Number 'DG-Nummer' %></label><input class="form-control" id="Number" name="Number" inputmode="numeric" maxlength="5" autocomplete="off" value="$NumberValue.ATT" aria-describedby="Number-hint"<% if $FieldError('Number') %> aria-invalid="true"<% end_if %>><p class="form-text" id="Number-hint"><%t App\Access.NumberHint 'Steht auf Ihrem Mitgliedsausweis und im Verzeichnis' %></p></div>
                <div class="dg-field"><label class="form-label" for="Email"><%t App\Access.Email 'E-Mail' %></label><input class="form-control" type="email" id="Email" name="Email" maxlength="254" autocomplete="email" value="$EmailValue.ATT"<% if $FieldError('Email') %> aria-invalid="true"<% end_if %>></div>
                <button class="btn btn-primary btn-sign"><%t App\Access.Submit 'Zugang anfordern' %></button>
            </form>
        </div>
    </div>
</div>
