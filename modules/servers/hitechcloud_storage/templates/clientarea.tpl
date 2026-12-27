{* HiTechCloud reseller module — client area. Everything printed is escaped. *}
<div class="hitechcloud-service">
{if $hc_error}
    <div class="alert alert-warning">{$hc_error|escape}</div>
{/if}
{if $hc_result}
    <div class="alert {if $hc_result.ok}alert-success{else}alert-danger{/if}">
        {$hc_result.message|escape}
        {if $hc_result.redirect}<br><a href="{$hc_result.redirect|escape}" target="_blank" rel="noopener noreferrer">{if $hc_lang == 'vi'}Mở{else}Open{/if}</a>{/if}
        {foreach from=$hc_result.data key=k item=v}
            <br><strong>{$k|escape}:</strong> <code style="word-break:break-all;white-space:pre-wrap">{$v|escape}</code>
        {/foreach}
    </div>
{/if}
{foreach from=$hc_sections item=section}
    <h4 style="text-transform:capitalize">{$section.title|escape}</h4>
    <table class="table table-condensed table-striped">
    {foreach from=$section.rows item=row}
        <tr><th style="width:35%;text-transform:capitalize">{$row[0]|escape}</th><td style="word-break:break-word">{$row[1]|escape}</td></tr>
    {/foreach}
    </table>
{/foreach}
{if $hc_actions}
    <h4>{if $hc_lang == 'vi'}Thao tác{else}Actions{/if}</h4>
    {foreach from=$hc_actions item=a}
        <form method="post" action="{$smarty.server.REQUEST_URI|escape}" class="form-inline" style="display:inline-block;margin:0 6px 8px 0"{if $a.confirm} onsubmit="return confirm('{$a.label|escape:'javascript'}?');"{/if}>
            <input type="hidden" name="token" value="{$token}">
            <input type="hidden" name="hc_action" value="{$a.key|escape}">
            {foreach from=$a.inputs item=f}
                <input type="{if $f.type == 'password'}password{else}text{/if}" name="hc_{$f.name|escape}" class="form-control input-sm" placeholder="{$f.label|escape}"{if $f.required} required{/if}>
            {/foreach}
            <button type="submit" class="btn btn-default btn-sm">{$a.label|escape}</button>
        </form>
    {/foreach}
{/if}
</div>
