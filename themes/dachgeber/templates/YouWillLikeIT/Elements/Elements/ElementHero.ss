<div class="dg-hero dg-hero--$Variant">
    <div class="container">
        $Heading('dg-hero__title')
        <% if $Lead %><p class="dg-hero__lead">$Lead</p><% end_if %>
        <% include YouWillLikeIT\\Elements\\CTALinks %>
    </div>
    <% if $Variant == 'home' %><% include Scene %><% end_if %>
</div>
