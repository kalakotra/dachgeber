<% if $SortedCTALinks.exists %>
    <ul class="dg-cta">
        <% loop $SortedCTALinks %>
            <li><a class="<% if $IsFirst %>btn btn-primary btn-sign<% else %>dg-textlink<% end_if %>" href="$URL"<% if $OpenInNew %> target="_blank" rel="noopener"<% end_if %>>$Title</a></li>
        <% end_loop %>
    </ul>
<% end_if %>
