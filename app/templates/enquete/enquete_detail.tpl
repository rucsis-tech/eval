{* P9 アンケート詳細（$Enquete / $questions / $answered。画像・回答人数は未連携） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/enquete/enquete.css">
{/block}

{block name="content"}
    <div class="pc-wrap pc-survey" data-survey-id="{$survey_id|escape}">

        <div id="detailView">
            <div class="back-row"><a href="/enquete/enquete_top">◀ アンケート一覧へ戻る</a></div>

            <div class="dt-wrap" id="dtWrap">
                {if !empty($Enquete) && $Enquete->id|default:'' != ''}
                <p class="dt-title">{$Enquete->title|escape}</p>
                <div class="dt-meta">
                    <span class="sv-pt">🎁{$Enquete->score|default:0|escape}pt</span>
                    {if $Enquete->end_text|default:'' != ''}
                    <span>{$Enquete->end_text|escape}まで</span>
                    {/if}
                </div>
                {if $Enquete->description|default:'' != ''}
                <p class="submit-note" style="text-align:left;margin-top:10px;">{$Enquete->description|escape|nl2br nofilter}</p>
                {/if}

                {if $answered|default:0 == 1}
                <p class="submit-note" style="margin-top:14px;">✓ このアンケートには回答済みです。</p>
                {/if}

                {foreach from=$questions|default:[] item=q key=qi name=qloop}
                {assign var=selectable value=$q.selectable|default:1}
                {assign var=is_multi value=($selectable > 1)}
                {assign var=input_type value='radio'}
                {if $is_multi}{assign var=input_type value='checkbox'}{/if}
                <div class="q-block" data-question-index="{$qi}">
                    <div class="q-head">
                        <span class="q-no">Q{$smarty.foreach.qloop.iteration}</span>
                        <span class="q-text">{$q.caption|default:''|escape}</span>
                        <span class="q-req">必須</span>
                    </div>
                    {if $is_multi}
                    <p class="q-opt-note">あてはまるものをすべて選択（最大{$selectable|escape}件）</p>
                    {/if}
                    {if $q.selects|default:[]|@count > 0}
                    <div class="opts">
                        {foreach from=$q.selects item=sel key=oi}
                        <label class="opt">
                            <input class="pick" type="{$input_type}" name="q{$qi}"
                                   data-q="{$qi}" data-o="{$oi}"
                                   {if $answered|default:0 == 1}disabled{/if}>
                            <span class="o-txt">{$sel.option|default:''|escape}</span>
                        </label>
                        {/foreach}
                    </div>
                    {/if}
                </div>
                {/foreach}

                {if $answered|default:0 == 1 && $ResultData|default:[]|@count > 0}
                <div class="q-block" style="margin-top:14px;">
                    <div class="q-head">
                        <span class="q-no">集計</span>
                        <span class="q-text">回答の内訳（1問目）</span>
                    </div>
                    <div class="opts" style="padding:10px 14px;">
                        {foreach from=$ResultData item=row}
                        <p style="font-size:11px;margin:6px 0;color:var(--text-sub);">
                            {$row.selects|escape} … {$row.result_percent|escape}%（{$row.result_count|escape}件）
                        </p>
                        {/foreach}
                    </div>
                </div>
                {/if}

                {else}
                <p class="submit-note">アンケートが見つからないか、終了しています。<a href="/enquete/enquete_top">一覧へ戻る</a></p>
                {/if}
            </div>

            {if !empty($Enquete) && $Enquete->id|default:'' != '' && $answered|default:0 != 1 && $questions|default:[]|@count > 0}
            <div class="submit-row">
                <button type="button" class="btn-submit disabled" id="submitBtn">回答する（🎁<span id="submitPt">{$Enquete->score|default:0|escape}</span>pt）</button>
            </div>
            <p class="submit-note">※ 回答は1人1回まで。回答内容は個人が特定されない形で集計されます。<br>選択肢は1問あたり最大50件・自由記述は500文字まで。</p>
            {/if}
        </div>

    </div>
{/block}

{block name="scripts"}
    <script src="/js/enquete/enquete_detail.js?v=20261209"></script>
{/block}