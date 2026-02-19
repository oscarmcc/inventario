import $ from 'jquery';
import 'datatables.net';

function initDatatable($container){
  const id = $container.data('dt-id');
  const ajax = $container.data('ajax') || null;
  const columns = $container.data('columns') || [];
  const serverSide = $container.data('server-side') == 1;
  const pageLength = parseInt($container.data('page-length')) || 10;
  const showSearch = $container.data('show-search') == 1;
  const showLength = $container.data('show-length') == 1;
  const $table = $container.find(`#${id}`);

  const $thead = $table.find('thead');
  $thead.empty();
  const $tr = $('<tr/>');
  columns.forEach(col => {
    $tr.append(`<th>${col.title || col.data}</th>`);
  });
  $thead.append($tr);

  if ( $.fn.DataTable.isDataTable($table) ) {
    $table.DataTable().destroy();
    $table.find('tbody').empty();
  }

  const ajaxOption = ajax ? {
    url: ajax,
    type: 'GET',
    data: function(d){
      const filters = {};
      $container.find('.datatable-filters').find('input,select,textarea').each(function(){
        const name = $(this).attr('name') || $(this).data('name') || $(this).attr('id');
        if (!name) return;
        if ($(this).is(':checkbox')){
          if(!filters[name]) filters[name]=[];
          if($(this).is(':checked')) filters[name].push($(this).val());
        } else if ($(this).is(':radio')){
          if($(this).is(':checked')) filters[name] = $(this).val();
        } else {
          const val = $(this).val();
          if (val !== null && val !== '') filters[name] = val;
        }
      });
      return $.extend({}, d, {filters: filters});
    }
  } : null;

  // determine DOM based on visibility of length and filter
  let domParts = '';
  domParts += showLength ? 'l' : '';
  domParts += showSearch ? 'f' : '';
  // core table + info + pagination
  const dom = (domParts || '') + 'rtip';

  const dt = $table.DataTable({
    processing: serverSide,
    serverSide: serverSide,
    ajax: ajaxOption,
    columns: columns,
    pageLength: pageLength,
    responsive: true,
    autoWidth: false,
    searching: showSearch,
    lengthChange: showLength,
    dom: dom
  });

  $container.on('change', '.datatable-filters input, .datatable-filters select, .datatable-filters textarea', function(){
    dt.ajax && dt.ajax.reload();
  });

  $container[0].datatable = dt;
}

document.addEventListener('DOMContentLoaded', function(){
  $('.datatable-component').each(function(){
    initDatatable($(this));
  });
});

export { initDatatable };
