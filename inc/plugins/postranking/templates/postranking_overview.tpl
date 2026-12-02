<html>
<head>
<title>{$mybb->settings['bbname']} - {$page_title}</title>
{$headerinclude}
</head>
<body>
{$header}
<div class="postranking postranking_overview">
{$postranking_nav}
{$postranking_stats}
<table border="0" cellspacing="{$theme['borderwidth']}" cellpadding="{$theme['tablespace']}" class="tborder postranking_intro">
<tr>
<td class="thead"><strong>{$lang->postranking_title}</strong></td>
</tr>
<tr>
<td class="trow1">{$postranking_intro}</td>
</tr>
</table>
<br />
<div class="postranking_cards h4w-grid">
{$postranking_cards}
</div>
</div>
{$footer}
</body>
</html>
