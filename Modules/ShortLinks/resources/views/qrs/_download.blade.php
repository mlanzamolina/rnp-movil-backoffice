<script>
    // PNG/WebP a partir del SVG en el navegador (el servidor no tiene imagick).
    $(document).on('click', '.qr-raster', async function (e) {
        e.preventDefault();
        const svg = await (await fetch(this.dataset.svg)).text();
        const img = new Image();
        img.src = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml' }));
        await img.decode();
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 1000;
        canvas.getContext('2d').drawImage(img, 0, 0, 1000, 1000);
        canvas.toBlob(blob => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = this.dataset.name + '.' + this.dataset.format;
            a.click();
        }, 'image/' + this.dataset.format);
    });
</script>
