<{$modify_link|default:''}>

<h2>[<{$repair_sn|default:''}>] <{$smarty.const._MD_TADREPAIR_FIXED_NOTICE}></h2>

<table class="table table-striped table-bordered table-hover">
  <caption class="sr-only visually-hidden"><{$smarty.const._MD_TADREPAIR_FIXED_NOTICE}></caption>
  <tbody>
    <tr>
      <th nowrap scope="row" style="width:5rem;">
        <{$smarty.const._MD_TADREPAIR_REPAIR_TITLE}>
      </th>
      <td>
        <{$repair_title|default:''}>
      </td>
    </tr>

      <{if $use_repair_place|default:true}>
        <tr>
          <th scope="row">
            <{$smarty.const._MD_TADREPAIR_PLACE}>
          </th>
          <td>
            <{$repair_place|default:''}>
          </td>
        </tr>
      <{/if}>


    <tr>
      <th nowrap scope="row">
        <{$smarty.const._MD_TADREPAIR_REPAIR_DATE}>
      </th>
      <td>
        <{$repair_date|default:''}>
      </td>
    </tr>

    <{if $use_repair_status|default:true}>
      <tr>
        <th nowrap scope="row">
          <{$smarty.const._MD_TADREPAIR_REPAIR_STATUS}>
        </th>
        <td>
          <{$repair_status|default:''}>
        </td>
      </tr>
    <{/if}>

      <tr>
        <th nowrap scope="row">
          <{$smarty.const._MD_TADREPAIR_REPAIR_UID}>
        </th>
        <td>
        <{if $fixed_link|default:'' || $smarty.session.tad_repair_adm|default:false}>
          <{$repair_name|default:''}>
        <{else}>
          僅管理者可見
        <{/if}>
        </td>
      </tr>
    <tr>
      <th nowrap scope="row">
        <{$smarty.const._MD_TADREPAIR_REPAIR_CONTENT}>
      </th>
      <td>
        <{$repair_content|default:''}>
      </td>
    </tr>
    <tr>
      <th nowrap scope="row">
        <{$smarty.const._MD_TADREPAIR_IMG}>
      </th>
      <td>
        <{$show_files|default:''}>
      </td>
    </tr>
  </tbody>
</table>


<{$fixed_link|default:''}>
<h2><{$smarty.const._MD_TADREPAIR_FIXED_STATUS}></h2>

<table class="table table-striped table-bordered table-hover">
  <caption class="sr-only visually-hidden"><{$smarty.const._MD_TADREPAIR_FIXED_STATUS}></caption>
  <tbody>
    <tr><th nowrap scope="row" style="width:5rem;"><{$smarty.const._MD_TADREPAIR_FIXED_UNIT_SN}></th><td>
      <{if $fixed_link and $fixed_uid==''}>
        <form action="index.php" method="post">
          <label for="new_unit_sn" class="sr-only visually-hidden"><{$smarty.const._MD_TADREPAIR_CHANGE_DEPARTMENT}></label>
          <select name="new_unit_sn" id="new_unit_sn">
            <{foreach from=$unit_menu key=sn item=title}>
              <option value="<{$sn|default:''}>" <{if $unit_sn==$sn}>selected<{/if}>><{$title|default:''}></option>
            <{/foreach}>
          </select>
          <input type="hidden" name="repair_sn" value="<{$repair_sn|default:''}>">
          <input type="hidden" name="unit_sn" value="<{$unit_sn|default:''}>">
          <{$xoops_token|default:''}>
          <button type="submit" name="op" value="move_to_unit" class="btn btn-warning btn-sm btn-xs"><{$smarty.const._MD_TADREPAIR_CHANGE_DEPARTMENT}></button>
        </form>
      <{else}>
        <{$unit_title|default:''}>
      <{/if}>
    </td></tr>
    <tr><th nowrap scope="row"><{$smarty.const._MD_TADREPAIR_FIXED_STATUS}></th><td><{$fixed_status|default:''}></td></tr>
    <tr><th nowrap scope="row"><{$smarty.const._MD_TADREPAIR_FIXED_CONTENT}></th><td><{$fixed_content|default:''}></td></tr>
    <tr><th nowrap scope="row"><{$smarty.const._MD_TADREPAIR_FIXED_DATE}></th><td><{$fixed_date|default:''}></td></tr>
    <tr><th nowrap scope="row"><{$smarty.const._MD_TADREPAIR_FIXED_UID}></th><td>
        <{if $xoops_isuser|default:false}>
          <{$fixed_name|default:''}>
        <{else}>
          僅登入後可見
        <{/if}>
      </td></tr>
    <tr>
      <th nowrap scope="row">
        <{$smarty.const._MD_TADREPAIR_IMG}>
      </th>
      <td>
        <{$show_fixed|default:''}>
      </td>
    </tr>
  </tbody>
</table>