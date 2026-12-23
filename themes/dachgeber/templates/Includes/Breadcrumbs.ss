<nav class="container pt-3" aria-label="<%t App\Breadcrumbs.Label 'Brotkrumen' %>">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="$BaseHref"><%t App\Breadcrumbs.Home 'Startseite' %></a></li>
        <% loop $BreadcrumbItems %>
            <li class="breadcrumb-item<% if $IsLast %> active<% end_if %>"<% if $IsLast %> aria-current="page"<% end_if %>><% if $IsLast %>$MenuTitle<% else %><a href="$Link">$MenuTitle</a><% end_if %></li>
        <% end_loop %>
    </ol>
</nav>
