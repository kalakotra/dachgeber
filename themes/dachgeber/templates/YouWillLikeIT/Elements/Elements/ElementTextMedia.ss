<% if $TextLayout == 'article' %>
    <div class="dg-prose">
        $Heading('dg-h2')
        $Content
        <% if $Image.exists %><% with $Image.ScaleMaxWidth(1000) %><img class="img-fluid" src="$URL" width="$Width" height="$Height" alt="$Up.ImageAltText.ATT" loading="lazy" decoding="async"><% end_with %><% end_if %>
        <% include YouWillLikeIT\\Elements\\CTALinks %>
    </div>
<% else %>
    <div class="row g-4 g-lg-5<% if $Image.exists %> align-items-center<% end_if %>">
        <div class="col-lg-6">
            <% if $Image.exists %>
                <% with $Image.ScaleMaxWidth(1200) %><img class="img-fluid" src="$URL" width="$Width" height="$Height" alt="$Up.ImageAltText.ATT" loading="lazy" decoding="async"><% end_with %>
            <% else %>
                $Heading('dg-h2')
            <% end_if %>
        </div>
        <div class="col-lg-6">
            <div class="dg-prose">
                <% if $Image.exists %>$Heading('dg-h2')<% end_if %>
                $Content
                <% include YouWillLikeIT\\Elements\\CTALinks %>
            </div>
        </div>
    </div>
<% end_if %>
