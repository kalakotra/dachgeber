<div class="dg-field">
    <label class="form-label" for="$Name">$Label</label>
    <% if $IsSelect %>
        <select class="form-select<% if $Error %> is-invalid<% end_if %>" id="$Name" name="$Name" autocomplete="$Autocomplete"<% if $Described %> aria-describedby="$Described"<% end_if %><% if $Error %> aria-invalid="true"<% end_if %>>
            <% loop $Options %><option value="$Value.ATT"<% if $Selected %> selected<% end_if %>>$Text</option><% end_loop %>
        </select>
    <% else_if $IsArea %>
        <textarea class="form-control<% if $Error %> is-invalid<% end_if %>" id="$Name" name="$Name" rows="4" maxlength="$Max"<% if $Described %> aria-describedby="$Described"<% end_if %><% if $Error %> aria-invalid="true"<% end_if %>>$Value</textarea>
    <% else %>
        <input class="form-control<% if $Error %> is-invalid<% end_if %>" type="$Type" id="$Name" name="$Name" value="$Value.ATT" autocomplete="$Autocomplete"<% if $IsNumber %> min="0" max="99" inputmode="numeric"<% else %> maxlength="$Max"<% end_if %><% if $Required %> aria-required="true"<% end_if %><% if $Described %> aria-describedby="$Described"<% end_if %><% if $Error %> aria-invalid="true"<% end_if %>>
    <% end_if %>
    <% if $Hint %><p class="form-text" id="{$Name}-hint">$Hint</p><% end_if %>
    <% if $Error %><p class="dg-error" id="{$Name}-error">$Error</p><% end_if %>
</div>
