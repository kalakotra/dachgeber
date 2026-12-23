<% if $ErrorList.exists %>
    <div class="alert alert-danger" role="alert" id="fehler" tabindex="-1">
        <p class="fw-bold mb-2"><%t App\Form.CheckErrors 'Bitte prüfen Sie diese Angaben:' %></p>
        <ul class="mb-0"><% loop $ErrorList %><li><a href="$Link" data-field="$Name">$Message</a></li><% end_loop %></ul>
    </div>
<% end_if %>
