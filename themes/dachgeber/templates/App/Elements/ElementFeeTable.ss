<div class="row g-4 g-lg-5">
    <div class="col-lg-6">
        $Heading('dg-h2')
        <div class="dg-prose">$Content</div>
        <% include YouWillLikeIT\\Elements\\CTALinks %>
    </div>
    <div class="col-lg-6">
        <dl class="dg-fees">
            <div><dt><%t App\Elements\ElementFeeTable.Standard 'Aktives Mitglied' %></dt><dd><%t App\Elements\ElementFeeTable.PerYear '{fee} im Jahr' fee=$SiteConfig.FeeStandard %></dd></div>
            <div><dt><%t App\Elements\ElementFeeTable.Adfc 'Mit ADFC-Mitgliedschaft' %></dt><dd><%t App\Elements\ElementFeeTable.PerYear '{fee} im Jahr' fee=$SiteConfig.FeeAdfc %></dd></div>
            <div><dt><%t App\Elements\ElementFeeTable.HostOnly 'Nur-Gastgeber' %></dt><dd><%t App\Elements\ElementFeeTable.Free 'kostenlos' %></dd></div>
        </dl>
        <% if $Footnote %><p class="mb-0">$FootnoteText</p><% end_if %>
    </div>
</div>
