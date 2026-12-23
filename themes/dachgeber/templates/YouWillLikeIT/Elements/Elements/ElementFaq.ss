<div class="row g-4 g-lg-5">
    <div class="col-lg-6">
        $Heading('dg-h2')
        <% if $Intro %><div class="dg-prose">$Intro</div><% end_if %>
        <% include YouWillLikeIT\\Elements\\CTALinks %>
    </div>
    <div class="col-lg-6">
        <% loop $SortedItems %>
            <details class="dg-faq" id="faq-$Up.ID-$ID">
                <summary>$Question</summary>
                <div class="dg-prose">$Answer</div>
            </details>
        <% end_loop %>
    </div>
</div>
