{if $template_type=='head'}
    <!-- HEAD ------------------------------------------------------------------------------------------------------->
    <!-- HEAD ------------------------------------------------------------------------------------------------------->
    <style>
    </style>
{/if}

{if $template_type=='body'}
    <!-- BODY ------------------------------------------------------------------------------------------------------->
    <!-- BODY ------------------------------------------------------------------------------------------------------->
    <h3>モーダル一覧</h3>
    <form method="POST">
        <input type="hidden" name="insert" value="1">
        <button class="btn btn-warning" type="submit">新規追加</button>
    </form>
    <table class="table table-striped">
        <thead>
        <tr>
            <th>優先順位</th>
            <th></th>
            <th>内容</th>
            <th>対象ステータス</th>
            <th>対象ページ</th>
            <th>配信期限</th>
            <th>頻度</th>
            <th>配信</th>
            <th></th>
        </tr>
        </thead>

        <tbody class="table-group-divider">
        {foreach $List as $key=>$Item}
            <tr>
                <td style="text-align: center">
                    <span style="font-size: 1.5rem;">{$key+1}</span><br>
                    p:{$Item->priority}
                </td>
                <td style="width:80px;">
                    {if !empty($Item->image_path)}
                        <img src="{$Item->image_path|s3}" width="100px">
                    {/if}
                </td>
                <td style="max-width:400px;">
                    {$Item->category}
                    <br>
                    {$Item->title}
                    <br>
                    {if $Item->caption}
                        <span style="border: 1px solid #444;border-radius: 4px;font-size:80%;padding:2px;">{$Item->caption}</span>
                    {/if}
                </td>
                <td style="max-width:400px;">
                    <div style="float:left;">
                        {foreach $Item->status as $key}
                            <div style="border: 1px solid #444;border-radius: 4px;font-size:80%;padding:2px;width: fit-content;">{$MODAL_STATUS[$key]}</div>
                        {/foreach}
                    </div>
                </td>
                <td style="min-width:100px;">
                    {foreach $Item->pages as $key}
                        {$MODAL_PAGES[$key]}
                    {/foreach}
                </td>
                <td style="min-width:100px;">
                    {$Item->start_at}<br>
                    　～{$Item->end_at}
                </td>
                <td>
                    <div class="mx-2">
                        {$Item->pattern}<br>
                        {$Item->days ? "{$Item->days}日後" : ''}
                    </div>
                </td>
                <td>
                    <a href="/cms/modal/index?closed={$Item->id}" onclick="return CheckConfirm('非表示に')">
                        <button class="btn btn-danger" style="">非表示</button>
                    </a>

                </td>
                <td>
                    <div class="d-flex">
                        <div style="margin-left: 20px;">
                            <a href="/cms/modal/edit?id={$Item->id}">
                                <button class="btn btn-primary">編集</button>
                            </a>
                        </div>
                    </div>
                </td>
            </tr>
        {/foreach}
        </tbody>
    </table>
{/if}


{if $template_type=='foot'}
    <!-- FOOT ------------------------------------------------------------------------------------------------------->
    <!-- FOOT ------------------------------------------------------------------------------------------------------->
    <script src="/cms/jslib/datetimepicker.js"></script>
    <script src="/js/cms/post.js"></script>
{literal}
    <script>
        createDatetimepicker({id: 'datetimeStart'});
        createDatetimepicker({id: 'datetimeEnd'});

        function clearValue() {
            document.getElementsByName('category')[0].value = '';
            document.getElementsByName('start')[0].value = '';
            document.getElementsByName('end')[0].value = '';
            document.getElementsByName('author')[0].value = '';
            document.getElementsByName('keyword')[0].value = '';
        }

    </script>
{/literal}

{/if}