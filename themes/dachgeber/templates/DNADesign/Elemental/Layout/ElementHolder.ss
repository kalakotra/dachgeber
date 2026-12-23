<div class="element $SimpleClassName.LowerCase $SectionClasses<% if $ExtraClass %> $ExtraClass<% end_if %>" id="$Anchor">
    <% if $HasBackgroundImage %>
        <% with $BackgroundImage.ScaleMaxWidth(1920) %><img class="dg-section-bg" src="$URL" width="$Width" height="$Height" alt="" loading="lazy" decoding="async"><% end_with %>
    <% end_if %>
    <% if $Element.HasOwnContainer %>$Element<% else %><div class="$ContainerClass">$Element</div><% end_if %>
</div>
