<% if $UsesBlocks && $SectionNav.exists %>
    <div class="container dg-guide">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4">
                <h1 class="dg-h1">$Title</h1>
                <nav class="dg-guide__nav" aria-label="<%t App\Page.Contents 'Auf dieser Seite' %>">
                    <ul class="list-unstyled mb-0"><% loop $SectionNav %><li><a href="$Link">$Title</a></li><% end_loop %></ul>
                </nav>
            </div>
            <div class="col-lg-8 dg-guide__content">$ElementalArea</div>
        </div>
    </div>
<% else_if $UsesBlocks %>
    $ElementalArea
<% else %>
    <div class="container dg-plain">
        <h1 class="dg-h1">$Title</h1>
        <div class="dg-prose">$Content</div>
        $Form
    </div>
<% end_if %>
