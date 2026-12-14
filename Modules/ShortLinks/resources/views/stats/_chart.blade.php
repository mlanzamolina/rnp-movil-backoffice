{{-- Barras de clics por día (ApexCharts del tema). Recibe $serie = ['12 octubre' => 3, ...]. --}}
<div id="sl-chart"></div>
@push('script')
    <script src="{{ asset('assets/js/plugins/apexcharts.min.js') }}"></script>
    <script>
        (function () {
            const serie = @json($serie);
            const max = Math.max(1, ...Object.values(serie));
            new ApexCharts(document.getElementById('sl-chart'), {
                chart: { type: 'bar', height: 380, toolbar: { show: false }, fontFamily: 'inherit' },
                // null en vez de 0: sin la rayita del borde en días sin clics, como ceyss.link.
                series: [{ name: @json(__('Clics')), data: Object.values(serie).map(v => v || null) }],
                xaxis: { categories: Object.keys(serie), labels: { hideOverlappingLabels: true } },
                yaxis: { min: 0, max: max, tickAmount: Math.min(max, 5), labels: { formatter: v => Math.round(v) } },
                colors: ['#93c5fd'],
                stroke: { show: true, width: 2, colors: ['#3b82f6'] },
                plotOptions: { bar: { borderRadius: 4, columnWidth: '70%' } },
                dataLabels: { enabled: false },
                grid: { borderColor: '#f1f1f1' },
            }).render();
        })();
    </script>
@endpush
