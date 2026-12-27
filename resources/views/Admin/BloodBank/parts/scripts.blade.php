<script>
    var columns = [
        {data: 'checkbox', name: 'checkbox', orderable: false, searchable: false},
        {data: 'code', name: 'code'},
        {data: 'name', name: 'name'},
        {data: 'city_name', name: 'city_name', orderable: false, searchable: false},
        {data: 'total_units', name: 'total_units', searchable: false},
        {data: 'coverage', name: 'coverage', orderable: false, searchable: false},
        {data: 'verified_badge', name: 'verified_badge', orderable: false, searchable: false},
        {data: 'status_badge', name: 'status_badge', orderable: false, searchable: false},
        {data: 'action', name: 'action', orderable: false, searchable: false},
    ];

    $(document).on('click', '.toggle-active-btn, .toggle-verified-btn', function (event) {
        event.preventDefault();
        var button = $(this);
        var id = button.data('id');
        var action = button.hasClass('toggle-active-btn') ? 'toggle-active' : 'toggle-verified';
        var url = "{{ url('admin/blood-banks') }}/" + id + "/" + action;

        button.prop('disabled', true);

        $.ajax({
            url: url,
            type: 'POST',
            data: {_token: "{{ csrf_token() }}"},
            success: function (response) {
                if (typeof my_toaster === 'function') {
                    my_toaster(response.message || 'تم التحديث بنجاح', 'success');
                }
                if ($.fn.DataTable.isDataTable('#exportexample')) {
                    $('#exportexample').DataTable().ajax.reload(null, false);
                }
            },
            error: function () {
                if (typeof my_toaster === 'function') {
                    my_toaster('حدث خطأ أثناء التحديث', 'error');
                }
                button.prop('disabled', false);
            }
        });
    });
</script>
