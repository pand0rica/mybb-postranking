<html>
<head>
<title>{$mybb->settings['bbname']} - {$page_title}</title>
{$headerinclude}
</head>
<body>
{$header}
<div class="postranking">
{$postranking_nav}
<table border="0" cellspacing="{$theme['borderwidth']}" cellpadding="{$theme['tablespace']}" class="tborder postranking_info">
<tr>
<td class="thead"><strong>{$ranking_title}</strong></td>
</tr>
<tr>
<td class="trow1">
{$ranking_description}
<div class="smalltext postranking_period_label"><strong>{$lang->postranking_period}:</strong> {$period_label}</div>
<div class="smalltext postranking_muted">{$count_note}</div>
{$postranking_period_select}
</td>
</tr>
</table>
<br />
{$postranking_summary}
{$postranking_table}
{$multipage}
</div>
{$footer}
</body>
</html>
