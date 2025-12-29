{{-- resources/views/components/toast-notifications.blade.php --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @if (session('success'))
            window.showToast("{{ session('success') }}", 'success');
        @endif

        @if (session('error'))
            window.showToast("{{ session('error') }}", 'error');
        @endif

        @if ($errors->any())
            let errorMsg = 'Validation Errors:\n';
            @foreach ($errors->all() as $error)
                errorMsg += '• {{ addslashes($error) }}\n';
            @endforeach
            window.showToast(errorMsg, 'error');
        @endif
    });
</script>
