<table border="0" cellspacing="{$theme['borderwidth']}" cellpadding="{$theme['tablespace']}" class="tborder postranking_card">
<tr>
<td class="thead"><strong><a href="{$card_url}">{$card_title}</a></strong></td>
</tr>
<tr>
<td class="trow1">
{$card_description}
<dl class="smalltext postranking_card_facts">
<dt>{$lang->postranking_period}</dt>
<dd>{$card_period}</dd>
<dt>{$lang->postranking_mode}</dt>
<dd>{$card_mode}</dd>
</dl>
<div class="smalltext postranking_muted">{$card_count_note}</div>
<div class="postranking_card_link"><a href="{$card_url}">{$lang->postranking_open_ranking}</a></div>
</td>
</tr>
</table>
