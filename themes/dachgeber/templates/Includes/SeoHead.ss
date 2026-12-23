<title>$SeoTitle</title>
$MetaTags(false)
<link rel="canonical" href="$CanonicalURL.ATT">
<% if $NoIndex %><meta name="robots" content="noindex, follow"><% end_if %>
<meta property="og:type" content="website">
<meta property="og:locale" content="de_DE">
<meta property="og:site_name" content="$SiteConfig.Title.ATT">
<meta property="og:title" content="$SeoTitle.ATT">
<meta property="og:description" content="$MetaDescription.ATT">
<meta property="og:url" content="$CanonicalURL.ATT">
<meta name="twitter:card" content="summary_large_image">
<% if $OGImage.exists %>
    <meta property="og:image" content="$OGImage.FocusFill(1200,630).AbsoluteURL.ATT">
<% else_if $SiteConfig.DefaultOGImage.exists %>
    <meta property="og:image" content="$SiteConfig.DefaultOGImage.FocusFill(1200,630).AbsoluteURL.ATT">
<% else %>
    <meta property="og:image" content="$FallbackOGImageURL.ATT">
<% end_if %>
