<script>
    $(document).on('click', '.sl-copy', function () {
        navigator.clipboard.writeText(this.dataset.url)
            .then(() => show_toastr(@json(__('Copiado')), this.dataset.url, 'success'));
    });
</script>
