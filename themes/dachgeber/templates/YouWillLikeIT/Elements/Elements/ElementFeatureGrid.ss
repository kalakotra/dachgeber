<div class="dg-features dg-features--$Variant">
    $Heading('dg-h2')
    <% if $Intro %><p class="dg-lead">$Intro</p><% end_if %>
    <% if $SortedItems.exists %>
        <% if $Variant == 'steps' %><ol class="row g-4 list-unstyled mb-0"><% else %><ul class="row g-4 list-unstyled mb-0"><% end_if %>
            <% loop $SortedItems %>
                <li class="<% if $Up.Variant == 'steps' %>col-sm-6 col-xl-3<% else %>col-md-6<% end_if %>">
                    <div class="dg-step">
                        <% if $Up.Variant == 'steps' %><span class="dg-step__number" aria-hidden="true">$Pos</span><% end_if %>
                        <$Up.ChildHeadingTag class="dg-h3">$Title</$Up.ChildHeadingTag>
                        <% if $Text %><p class="mb-0">$Text</p><% end_if %>
                        <% if $Link.exists %><a class="dg-textlink" href="$Link.URL"<% if $Link.OpenInNew %> target="_blank" rel="noopener"<% end_if %>>$Link.Title</a><% end_if %>
                    </div>
                </li>
            <% end_loop %>
        <% if $Variant == 'steps' %></ol><% else %></ul><% end_if %>
    <% end_if %>
    <% if $SortedCTALinks.exists %><p class="mt-4 mb-0"><% loop $SortedCTALinks %><a class="dg-textlink" href="$URL">$Title</a> <% end_loop %></p><% end_if %>
</div>
