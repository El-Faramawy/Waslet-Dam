<script>

    function my_toaster(message = 'تم بنجاح ', type = 'success') {
        var color1 = '#059669';
        var color2 = '#10B981';
        if (type == 'error') {
            color1 = '#B91C1C';
            color2 = '#EF4444';
        } else if (type == 'info') {
            color1 = '#1E293B';
            color2 = '#334155';
        } else if (type == 'warning') {
            color1 = '#D97706';
            color2 = '#F59E0B';
        }

        Toastify({
            text: message,
            duration: 3200,
            newWindow: true,
            close: true,
            gravity: "top",
            position: "right",
            stopOnFocus: true,
            style: {
                background: "linear-gradient(135deg, " + color1 + ", " + color2 + ")",
                borderRadius: "10px",
                fontFamily: "'Cairo', sans-serif",
                fontWeight: "700",
                boxShadow: "0 10px 25px rgba(15, 23, 42, 0.2)"
            },
            onClick: function(){}
        }).showToast();
    }

</script>

<script>
    @if(session()->has('message'))
    var type = "{{ session()->get('type') }}"
    var message = "{{ session()->get('message') }}"
    my_toaster(message,type)
    @endif
</script>
