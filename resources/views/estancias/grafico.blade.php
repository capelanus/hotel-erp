<x-app-layout>
    <h1>Gráfico de estancias</h1>

    <div id="timeline" style="height: 400px;"></div>

    <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
    <script type="text/javascript">
        google.charts.load('current', {'packages':['timeline']});
        google.charts.setOnLoadCallback(drawChart);

        function drawChart() {
            var container = document.getElementById('timeline');
            var chart = new google.visualization.Timeline(container);
            var dataTable = new google.visualization.DataTable();

            dataTable.addColumn({ type: 'string', id: 'Habitacion' });
            dataTable.addColumn({ type: 'date', id: 'Start' });
            dataTable.addColumn({ type: 'date', id: 'End' });

            dataTable.addRows([
                @foreach($data as $d)
                    ['{{ $d['habitacion'] }}', new Date('{{ $d['checkin'] }}'), new Date('{{ $d['checkout'] }}')],
                @endforeach
            ]);

            var options = {
                timeline: { showRowLabels: true },
                avoidOverlappingGridLines: false
            };

            chart.draw(dataTable, options);
        }
    </script>
</x-app-layout>
