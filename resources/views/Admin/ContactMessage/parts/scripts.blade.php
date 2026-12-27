<script>
    var columns = [
        {data: 'checkbox', name: 'checkbox', orderable: false, searchable: false},
        {data: 'ticket_code', name: 'code'},
        {data: 'source_badge', name: 'source', orderable: false, searchable: false},
        {data: 'priority_badge', name: 'priority', orderable: false, searchable: false},
        {data: 'name', name: 'name'},
        {data: 'phone', name: 'phone'},
        {data: 'city_name', name: 'city_name', orderable: false, searchable: false},
        {data: 'subject', name: 'subject'},
        {data: 'read_status', name: 'read_status', orderable: false, searchable: false},
        {data: 'created_at_formatted', name: 'created_at'},
        {data: 'action', name: 'action', orderable: false, searchable: false},
    ];

    $(document).on('click', '.toggle-read-btn', function (event) {
        event.preventDefault();
        var button = $(this);
        var id = button.data('id');
        var url = "{{ url('admin/contact-messages') }}/" + id + "/toggle-read";

        button.prop('disabled', true);

        $.ajax({
            url: url,
            type: 'POST',
            data: {_token: "{{ csrf_token() }}"},
            success: function (response) {
                if (typeof my_toaster === 'function') {
                    my_toaster(response.message || 'تم تحديث حالة الرسالة بنجاح', 'success');
                }
                if ($.fn.DataTable.isDataTable('#exportexample')) {
                    $('#exportexample').DataTable().ajax.reload(null, false);
                }
            },
            error: function () {
                if (typeof my_toaster === 'function') {
                    my_toaster('حدث خطأ أثناء تحديث حالة الرسالة', 'error');
                }
                button.prop('disabled', false);
            }
        });
    });
</script>
