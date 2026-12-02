<form action="postranking.php" method="get" class="postranking_period_form">
<input type="hidden" name="id" value="{$ranking_id}" />
<label for="postranking_period"><strong>{$lang->postranking_select_period}:</strong></label>
<select name="period" id="postranking_period">
{$period_options}
</select>
<input type="submit" class="button" value="{$lang->postranking_show}" />
</form>
