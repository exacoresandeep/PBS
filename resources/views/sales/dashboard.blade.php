@extends('layouts.app')

@section('title', 'Executive Productivity & Sales Dashboard')

@section('content')
@php
    
    $dashboard =  [
         
        
        // 'attendance' => 78,
        'monthly' => [
            'labels'   => ['January', 'February', 'March', 'April', 'May'],
            'target'   => [5.8, 5.5, 5.0, 4.4, 4.6],
            'achieved' => [5.3, 5.2, 4.6, 4.0, 4.2],
        ],
        'current_month' => [
            'percent'   => 55,
            'target'    => '30 Ton',
            'achieved'  => '10 Ton',
            'remaining' => '20 Ton',
        ],
        'dealer_sales' => [
            'labels' => ['ABC Steels', 'Metro Steel', 'Royal Steels', 'Prime Steel', 'Apex Metal',
                         'Vishal Steel', 'Southern Steel', 'Classic Iron', 'National Steel', 'Greenfield Steel'],
            'values' => [570, 500, 470, 490, 390, 330, 300, 260, 180, 160],
        ],
    ];

@endphp

<style>
    .ed-gauge-stats{
        text-align: center;
    }
    span.select2-selection.select2-selection--single{
        height: 36px;
    }
    :root{
        --ed-red:#b03433;
        --ed-blue:#0b2d7a;
        --ed-black:#111111;
        --ed-green:#1fa24e;
        --ed-panel:#f3f3f4;
        --ed-tile-border:#e6e7e9;
        --ed-text:#1c1c1c;
    }
    .exec-dashboard{margin:0 auto;padding:16px 20px 28px;font-size:12px;color:var(--ed-text);font-family:Arial,Helvetica,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
    .exec-dashboard *{box-sizing:border-box}

    /* ---------- Heading ---------- */
    .exec-dashboard .ed-head{margin:0 0 2px}
    .exec-dashboard .ed-head h1{font-size:21px;line-height:1.2;font-weight:700;margin:0 0 3px;letter-spacing:-.2px}
    .exec-dashboard .ed-head p{font-size:11px;color:#3d3d3d;margin:0}

    /* ---------- Filters ---------- */
    .exec-dashboard .ed-filter-title{font-size:11px;color:#4a4a4a;margin:14px 0 6px}
    .exec-dashboard .ed-filters{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:16px;margin:0 0 12px}
    
    /* ---------- KPI strip ---------- */
    .exec-dashboard .ed-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:12px}
    .exec-dashboard .ed-kpi{background:#f4f4f5;border-radius:8px;padding:10px 12px;min-height:66px;display:flex;flex-direction:column;justify-content:space-between;gap:8px;min-width:0}
    .exec-dashboard .ed-kpi-row{display:flex;align-items:center;justify-content:space-between;gap:8px}
    .exec-dashboard .ed-kpi-row i{font-size:14px;color:#2b2b2b}
    .exec-dashboard .ed-kpi-value,.exec-dashboard .ed-kpi-value1{font-size:21px;font-weight:700;line-height:1;letter-spacing:-.3px;white-space:nowrap}
    .exec-dashboard .ed-kpi-label{font-size:10px;line-height:1.3;color:#2f2f2f}

    /* ---------- Layout ---------- */
    .exec-dashboard .ed-main{display:grid;grid-template-columns:minmax(270px,1fr) minmax(0,3.05fr);gap:10px;margin-bottom:10px;align-items:stretch}
    .exec-dashboard .ed-left{display:grid;grid-template-rows:auto 1fr 1fr;gap:10px;min-width:0}
    .exec-dashboard .ed-right{display:grid;grid-template-rows:auto 1fr;gap:10px;min-width:0}
    .exec-dashboard .ed-panel{background:var(--ed-panel);border-radius:8px;padding:11px 12px;min-width:0;display:flex;flex-direction:column}
    .exec-dashboard .ed-panel-title{font-size:12px;font-weight:700;margin:0 0 10px;color:var(--ed-text);letter-spacing:0}

    /* ---------- Attendance ---------- */
    .exec-dashboard .ed-attendance{margin:auto 0}
    .exec-dashboard .ed-progress{height:16px;border-radius:5px;background:#dcdcdc;overflow:hidden;margin:2px 0 7px}
    .exec-dashboard .ed-progress span{display:block;height:100%;width:0;background:var(--ed-green);border-radius:5px}
    .exec-dashboard .ed-progress-labels{position:relative;height:12px;font-size:9px;color:#4a4a4a}
    .exec-dashboard .ed-progress-labels .l{position:absolute;left:0}
    .exec-dashboard .ed-progress-labels .m{position:absolute;left:78%;transform:translateX(-100%)}
    .exec-dashboard .ed-progress-labels .r{position:absolute;right:0}

    /* ---------- Donuts ---------- */
    .exec-dashboard .ed-donut-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex:1;padding:2px 4px 4px}
    .exec-dashboard .ed-donut{position:relative;width:104px;height:104px;flex:0 0 104px}
    .exec-dashboard .ed-donut canvas{position:absolute;inset:0;width:100%!important;height:100%!important}
    .exec-dashboard .ed-donut-center{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;pointer-events:none;line-height:1.18}
    .exec-dashboard .ed-donut-center strong{font-size:17px;font-weight:700}
    .exec-dashboard .ed-donut-center span{font-size:10px;color:#333}
    .exec-dashboard .ed-legend{display:flex;flex-direction:column;gap:14px;font-size:10px;color:#333;min-width:0}
    .exec-dashboard .ed-legend-item{display:flex;gap:7px;align-items:flex-start;line-height:1.25}
    .exec-dashboard .ed-swatch{width:9px;height:9px;border-radius:2px;margin-top:2px;flex:0 0 9px}
    .exec-dashboard .ed-legend-item b{display:block;font-weight:400}

    /* ---------- Summary tiles ---------- */
    .exec-dashboard .ed-gap-title{margin-top:14px}
    .exec-dashboard .ed-tiles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
    .exec-dashboard .ed-tile{background:#fff;border:1px solid var(--ed-tile-border);border-radius:6px;padding:8px 10px;min-height:58px;display:flex;flex-direction:column;justify-content:space-between;gap:10px;min-width:0}
    .exec-dashboard .ed-tile-label{font-size:10px;color:#2f2f2f;line-height:1.25}
    .exec-dashboard .ed-tile-value{font-size:17px;font-weight:700;line-height:1.1;text-align:right;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

    /* ---------- Charts row ---------- */
    .exec-dashboard .ed-charts{display:grid;grid-template-columns:1.55fr 1fr;gap:10px;min-height:235px}
    .exec-dashboard .ed-chart-box{position:relative;flex:1;min-height:150px}
    .exec-dashboard .ed-chart-box canvas{position:absolute;inset:0;width:100%!important;height:100%!important}

    /* ---------- Gauge ---------- */
    .exec-dashboard .ed-gauge-wrap{margin:auto 0}
    .exec-dashboard .ed-gauge{position:relative;width:100%;max-width:252px;height:116px;margin:0 auto}
    .exec-dashboard .ed-gauge canvas{position:absolute;inset:0;width:100%!important;height:100%!important}
    .exec-dashboard .ed-gauge-center{position:absolute;left:0;right:0;top:50%;text-align:center;line-height:1.2}
    .exec-dashboard .ed-gauge-center strong{display:block;font-size:20px;font-weight:700}
    .exec-dashboard .ed-gauge-center span{display:block;font-size:10px}
    .exec-dashboard .ed-gauge-scale{position:absolute;left:-4%;right:-4%;bottom:-17px;display:flex;justify-content:space-between;font-size:9px;color:#333;pointer-events:none}
    .exec-dashboard .ed-gauge-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin-top:32px;padding:0 2px}
    .exec-dashboard .ed-gauge-stats span{display:block;font-size:10px;color:#2f2f2f;line-height:1.3}
    .exec-dashboard .ed-gauge-stats b{display:block;font-size:11px;font-weight:400}

    /* ---------- Dealer chart ---------- */
    .exec-dashboard .ed-bottom{display:grid;grid-template-columns:1fr;gap:10px}
    .exec-dashboard .ed-dealer-box{position:relative;height:192px;margin-top:2px}
    .exec-dashboard .ed-dealer-box canvas{position:absolute;inset:0;width:100%!important;height:100%!important}

    /* ---------- Responsive ---------- */
    @media (max-width:1180px){
        .exec-dashboard .ed-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}
        .exec-dashboard .ed-main{grid-template-columns:1fr}
        .exec-dashboard .ed-left{grid-template-columns:repeat(3,minmax(0,1fr));grid-template-rows:auto}
        .exec-dashboard .ed-donut-row{gap:8px}
        .exec-dashboard .ed-donut{width:92px;height:92px;flex:0 0 92px}
    }
    @media (max-width:820px){
        .exec-dashboard .ed-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
        .exec-dashboard .ed-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
        .exec-dashboard .ed-left{grid-template-columns:1fr}
        .exec-dashboard .ed-charts{grid-template-columns:1fr}
        .exec-dashboard .ed-tiles{grid-template-columns:repeat(2,minmax(0,1fr))}
        .exec-dashboard .ed-dealer-box{height:170px}
    }
    @media (max-width:520px){
        .exec-dashboard{padding:12px}
        .exec-dashboard .ed-filters{grid-template-columns:1fr}
        .exec-dashboard .ed-tiles{grid-template-columns:1fr 1fr}
    }
    @media print{
        .exec-dashboard{max-width:none;padding:0}
    }
</style>

<div class="exec-dashboard" id="executiveDashboard">

    {{-- ================= Heading ================= --}}
    <header class="ed-head">
        <h1>Executive Productivity &amp; Sales Dashboard</h1>
        <p>Overview of Executive Productivity, Leads and Sales Performance</p>
    </header>

    {{-- ================= Filters ================= --}}
    <div class="ed-filter-title">Filter By Status:</div>
    <div class="ed-filters">
        <div class="ed-field">
            <label for="fromDate">From Date</label>
            <input type="date" class="form-control inputfilter" id="fromDate" placeholder="DD/MM/YYYY" autocomplete="off"
                   value="">
        </div>
        <div class="ed-field">
            <label for="toDate">To Date</label>
            <input type="date" class="form-control inputfilter" id="toDate" placeholder="DD/MM/YYYY" autocomplete="off"
                   value="">
        </div>
        <div class="ed-field">
            <label for="region">Region</label>
            <select class="form-control inputfilter" id="region" name="region_id">
                <option value="">Select</option>
                @foreach($regions as $region)
                    <option value="{{ $region->id }}">
                        {{ $region->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="ed-field">
            <label for="executive">Executive</label>
            <select class="form-control inputfilter" id="executive" name="executive_type_id">
                <option value="">Select</option>
                @foreach($employeeTypes as $executive)
                    <option value="{{ $executive->id }}">
                        {{ $executive->type_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="ed-field">
            <label for="employeeName">Employee Name</label>
            <select class="form-control inputfilter" id="employeeName" name="employee_id">
                <option value="">All Employees</option>
            </select>
        </div>
    </div>

    {{-- ================= KPI strip ================= --}}
    <div class="ed-kpis">
        
            

    <div class="ed-kpi">
        <div class="ed-kpi-row">
            <i class="fa fas fa-users"></i>
            <strong class="ed-kpi-value1" id="employeeCount">{{ $employeeCount }}</strong>
        </div>
        <div class="ed-kpi-label">Total Executive</div>
    </div>

    <div class="ed-kpi">
        <div class="ed-kpi-row">
            <i class="fa fas fa-hand-holding-usd"></i>
            <strong class="ed-kpi-value" id="InfluencerCount">0</strong>
        </div>
        <div class="ed-kpi-label">Influencer<br>Open/Follow-up</div>
    </div>

    <div class="ed-kpi">
        <div class="ed-kpi-row">
            <i class="fa fas fa-filter"></i>
            <strong class="ed-kpi-value" id="OpenFollowupCount">0</strong>
        </div>
        <div class="ed-kpi-label">Leads<br>Open/Follow-up</div>
    </div>

    <div class="ed-kpi">
        <div class="ed-kpi-row">
            <i class="fa far fa-check-circle"></i>
            <strong class="ed-kpi-value" id="LeadWonCount">0</strong>
        </div>
        <div class="ed-kpi-label">Won Leads</div>
    </div>

    <div class="ed-kpi">
        <div class="ed-kpi-row">
            <i class="fa fas fa-bullseye"></i>
            <strong class="ed-kpi-value" id="MonthlyTargetCount">0 Ton</strong>
        </div>
        <div class="ed-kpi-label">Monthly Target</div>
    </div>

    <div class="ed-kpi">
        <div class="ed-kpi-row">
            <i class="fa fas fa-trophy"></i>
            <strong class="ed-kpi-value" id="AchievementCount">0 Ton</strong>
        </div>
        <div class="ed-kpi-label">Achievement</div>
    </div>


    </div>

    {{-- ================= Main grid ================= --}}
    <div class="ed-main">

        {{-- ---------- Left column ---------- --}}
        <div class="ed-left">

            <section class="ed-panel">
                <h2 class="ed-panel-title">Overall Performance Rating</h2>
                <div class="ed-attendance">
                    <div class="ed-progress"><span id="performanceBar" style="width:50%"></span></div>
                    <div class="ed-progress-labels">
                        <span class="l">0%</span>
                        <span class="m" id="performanceBarPercentage"></span>
                        <span class="r">100%</span>
                    </div>
                </div>
            </section>

           <section class="ed-panel">
                <h2 class="ed-panel-title">Lead + Influencer Quantity</h2>

                <div class="ed-donut-row">
                    <div class="ed-donut">
                        <canvas id="qtyDonut"></canvas>
                        <div class="ed-donut-center">
                            <strong id="qtyTotal">0 Ton</strong>
                            <span>Total </span>
                        </div>
                    </div>

                    <div class="ed-legend">
                        <span class="ed-legend-item">
                            <i class="ed-swatch" style="background:#b03433"></i>
                            <span>Won <b id="qtyWon">0 Ton</b></span>
                        </span>

                        <span class="ed-legend-item">
                            <i class="ed-swatch" style="background:#111111"></i>
                            <span>Lost <b id="qtyLost">0 Ton</b></span>
                        </span>
                    </div>
                </div>
            </section>

            <section class="ed-panel">
                <h2 class="ed-panel-title">Lead + Influencer Count</h2>

                <div class="ed-donut-row">
                    <div class="ed-donut">
                        <canvas id="countDonut"></canvas>
                        <div class="ed-donut-center">
                            <strong id="countTotal">0</strong>
                            <span>Total</span>
                        </div>
                    </div>

                    <div class="ed-legend">
                        <span class="ed-legend-item">
                            <i class="ed-swatch" style="background:#b03433"></i>
                            <span>Won <b id="countWon">0 (0%)</b></span>
                        </span>

                        <span class="ed-legend-item">
                            <i class="ed-swatch" style="background:#0b2d7a"></i>
                            <span>Open <b id="countOpen">0 (0%)</b></span>
                        </span>

                        <span class="ed-legend-item">
                            <i class="ed-swatch" style="background:#111111"></i>
                            <span>Lost <b id="countLost">0 (0%)</b></span>
                        </span>
                    </div>
                </div>
            </section>

        </div>

        {{-- ---------- Right column ---------- --}}
        <div class="ed-right">

            {{-- Summary panel --}}
            <section class="ed-panel">
                <h2 class="ed-panel-title">Lead Performance Summary</h2>

                <div class="ed-tiles">
                    <div class="ed-tile">
                        <span class="ed-tile-label">Total Lead Opens/ Follow Up</span>
                        <strong class="ed-tile-value" id="openLeadCount">0 Ton</strong>
                    </div>

                    <div class="ed-tile">
                        <span class="ed-tile-label">Unique Lead</span>
                        <strong class="ed-tile-value" id="uniqueLeadCount">0 Ton</strong>
                    </div>

                    <div class="ed-tile">
                        <span class="ed-tile-label">Total Won</span>
                        <strong class="ed-tile-value" id="wonLeadCount">0 Ton</strong>
                    </div>

                    <div class="ed-tile">
                        <span class="ed-tile-label">Total Lost</span>
                        <strong class="ed-tile-value" id="lostLeadCount">0 Ton</strong>
                    </div>
                </div>

                <h2 class="ed-panel-title ed-gap-title">Influencer Performance Summary</h2>

                <div class="ed-tiles">
                    <div class="ed-tile">
                        <span class="ed-tile-label">Total Influencer Open</span>
                        <strong class="ed-tile-value" id="openInfluencerCount">0 Ton</strong>
                    </div>

                    <div class="ed-tile">
                        <span class="ed-tile-label">Unique Influencer</span>
                        <strong class="ed-tile-value" id="uniqueInfluencerCount">0 Ton</strong>
                    </div>

                    {{-- <div class="ed-tile">
                        <span class="ed-tile-label">Total Won</span>
                        
                        <strong class="ed-tile-value" id="wonInfluencerCount">0 Ton</strong>
                    </div> --}}
                    <div class="ed-tile">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="ed-tile-label">Total Won</span>

                            <button type="button" class="btn btn-sm btn-success"
                                    id="exportWonInfluencer">
                                <i class="fa fas fa-upload"></i>
                            </button>
                        </div>

                        <strong class="ed-tile-value" id="wonInfluencerCount">0 Ton</strong>
                    </div>

                    <div class="ed-tile">
                        <span class="ed-tile-label">Total Lost</span>
                        <strong class="ed-tile-value" id="lostInfluencerCount">0 Ton</strong>
                    </div>
                </div>
            </section>

            {{-- Charts row --}}
            <div class="ed-charts">

                <section class="ed-panel">
                    <h2 class="ed-panel-title">Target vs Achievement By Executive</h2>
                    
                    <div class="ed-chart-box"><canvas id="executiveChart"></canvas></div>
                </section>

                <section class="ed-panel">
                    <h2 class="ed-panel-title">Target vs Achievement (Current Month)</h2>

                    <div class="ed-gauge-wrap">
                        <div class="ed-gauge">
                            <canvas id="currentMonthGauge"></canvas> 
                            <div class="ed-gauge-center">
                                <strong id="currentMonthPercent">0%</strong>
                                <span>Achieved</span>
                            </div>

                            <div class="ed-gauge-scale">
                                <span>0%</span>
                                <span>100%</span>
                            </div>
                        </div>

                        <div class="ed-gauge-stats">
                            <div>
                                <span>Target</span>
                                <b id="currentMonthTarget">0 Ton</b>
                            </div>

                            <div>
                                <span>Achieved</span>
                                <b id="currentMonthAchieved">0 Ton</b>
                            </div>

                            <div>
                                <span>Remaining</span>
                                <b id="currentMonthRemaining">0 Ton</b>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </div>

    {{-- ================= Dealer chart ================= --}}
    {{-- <div class="ed-bottom">
       
    </div> --}}
    <div class="ed-charts">
        <section class="ed-panel">
            <h2 class="ed-panel-title">Dealer Sales by Executive</h2>
            <div class="ed-dealer-box"><canvas id="dealerSalesChart"></canvas></div>
        </section>
    
        <section class="ed-panel">
            <h2 class="ed-panel-title">Route Overview</h2>
            <div class="ed-dealer-box"><canvas id="routeOverviewChart"></canvas></div>
            
        </section>
        
       
    </div>

</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    $('#exportWonInfluencer').on('click', function () {

    let fromDate = $('#fromDate').val();
    let toDate = $('#toDate').val();
    let region_id= $('#region').val();
    let employee_type_id=  $('#executive').val();
    let employee_id=  $('#employeeName').val();

    if (fromDate && toDate) {
       

    let url = "{{ route('sales.exportWonInfluencer') }}" +
        "?from_date=" + encodeURIComponent(fromDate) +
        "&to_date=" + encodeURIComponent(toDate) +
        "&region_id=" + encodeURIComponent(region_id) +
        "&employee_type_id=" + encodeURIComponent(employee_type_id) +
        "&employee_id=" + encodeURIComponent(employee_id);

        window.location.href = url;
    }
});
let routeOverviewChart = null;

function loadRouteOverview(dealer_id, from_date, to_date) {

    $.ajax({
        url: "{{ route('route.overview.data') }}",
        type: "GET",
        data: {
            dealer_id: dealer_id,
            from_date: from_date,
            to_date: to_date
        },

        success: function(response) {

            const ctx = document.getElementById('routeOverviewChart');

            if (routeOverviewChart) {
                routeOverviewChart.data.labels = response.labels;
                routeOverviewChart.data.datasets[0].data = response.lead_counts;
                routeOverviewChart.data.datasets[1].data = response.visit_counts;
                routeOverviewChart.update();
                return;
            }

            routeOverviewChart = new Chart(ctx, {
                type: 'bar',

                data: {
                    labels: response.labels,

                    datasets: [
                        {
                            label: 'Leads',
                            data: response.lead_counts,
                            backgroundColor: '#153d82',
                            borderRadius: 5,
                            barPercentage: 0.55
                        },
                        {
                            label: 'Dealer Visits',
                            data: response.visit_counts,
                            backgroundColor: '#28a745',
                            borderRadius: 5,
                            barPercentage: 0.55
                        }
                    ]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },

                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        },

        error: function(xhr) {
            console.log(xhr.responseText);
        }
    });
}


const donutCharts = {};
let currentMonthGauge = null;
let executiveChartInstance = null;
function donutChart(id, segments) {

    const canvas = document.getElementById(id);
    if (!canvas) return;

    if (donutCharts[id]) {
        donutCharts[id].data.labels = segments.map(s => s.label);
        donutCharts[id].data.datasets[0].data = segments.map(s => Number(s.value) || 0);
        donutCharts[id].data.datasets[0].backgroundColor = segments.map(s => s.color);

        donutCharts[id].update();
        return;
    }

    donutCharts[id] = new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: segments.map(s => s.label),
            datasets: [{
                data: segments.map(s => Number(s.value) || 0),
                backgroundColor: segments.map(s => s.color),
                borderWidth: 0,
                hoverOffset: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 600 },
            cutout: '62%',
            plugins: {
                legend: { display: false }
            }
        }
    });
}
function loadExecutiveChart(chartData) {

    const ctx = document.getElementById('executiveChart');

    if (!ctx) return;

    if (executiveChartInstance) {
        executiveChartInstance.destroy();
    }

    executiveChartInstance = new Chart(ctx, {
        type: 'bar',

        data: {
            labels: chartData.labels,

            datasets: [
                {
                    label: 'Target',
                    data: chartData.target,
                    backgroundColor: '#15377A',
                    borderRadius: 0,
                    barPercentage: 0.8,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Achieved',
                    data: chartData.achieved,
                    backgroundColor: '#B33636',
                    borderRadius: 0,
                    barPercentage: 0.8,
                    categoryPercentage: 0.7
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'top',
                    align: 'end'
                },

                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' +
                                context.parsed.y + ' Ton';
                        }
                    }
                }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                },

                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}
    

let dealerSalesChart = null;

function loadDealerSalesChart(dealer) {

    const canvas = document.getElementById('dealerSalesChart');
    if (!canvas) return;

    const labels = dealer.labels || [];
    const values = dealer.quantities || []; // Corrected here

    // console.log('Dealer Labels:', labels);
    // console.log('Dealer Quantities:', values);

    const dealerColors = [
        '#bd1515',
    ];

    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: true,
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' +
                            Number(context.raw).toLocaleString(
                                'en-IN',
                                { minimumFractionDigits: 2 }
                            );
                    }
                }
            }
        },

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 2
                }
            }
        }
    };

    if (dealerSalesChart) {

        dealerSalesChart.data.labels = labels;
        dealerSalesChart.data.datasets[0].data = values;

        dealerSalesChart.data.datasets[0].backgroundColor =
            labels.map((_, i) => dealerColors[i % dealerColors.length]);

        dealerSalesChart.update();
        return;
    }

    dealerSalesChart = new Chart(canvas, {
        type: 'bar',

        data: {
            labels: labels,
            datasets: [{
                label: 'Dealer Sales',
                data: values,
                backgroundColor: labels.map(
                    (_, i) => dealerColors[i % dealerColors.length]
                ),
                borderWidth: 0,
                borderRadius: 5
            }]
        },

        options: chartOptions
    });
}

    (function () {
    'use strict';

    if (typeof Chart === 'undefined') {
        console.error('Chart.js failed to load.');
        return;
    }

    Chart.defaults.font.family = 'Arial, Helvetica, sans-serif';
    Chart.defaults.font.size = 9;
    Chart.defaults.color = '#333';

    /* Draws the small value labels above / inside bars. */
    const valueLabels = {
        id: 'valueLabels',
        afterDatasetsDraw: function (chart, args, opts) {
            if (!opts || !opts.display) return;
            const ctx = chart.ctx;
            ctx.save();
            ctx.font = (opts.weight || 600) + ' ' + (opts.size || 7) + 'px Arial, Helvetica, sans-serif';
            ctx.fillStyle = opts.color || '#333';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            chart.data.datasets.forEach(function (dataset, di) {
                const meta = chart.getDatasetMeta(di);
                if (meta.hidden) return;
                meta.data.forEach(function (bar, i) {
                    const raw = dataset.data[i];
                    if (raw === null || raw === undefined) return;
                    const text = opts.formatter ? opts.formatter(raw, i) : raw;
                    if (opts.position === 'inside') {
                        if ((bar.base - bar.y) < 12) return;
                        ctx.fillText(text, bar.x, bar.y + (opts.offset || 9));
                    } else {
                        ctx.fillText(text, bar.x, bar.y - (opts.offset || 4));
                    }
                });
            });
            ctx.restore();
        }
    };
    Chart.register(valueLabels);

    const baseOptions = {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 600 },
        layout: { padding: { top: 8, right: 4, bottom: 0, left: 0 } }
    };

    
    /* ================= Target vs Achievement By Executive ================= */
    
    /* ================= Current month gauge ================= */

    function initializeCurrentMonthGauge() {

        const ctx = document.getElementById('currentMonthGauge');

        if (!ctx) return;

        // Prevent duplicate chart initialization
        if (currentMonthGauge) {
            currentMonthGauge.destroy();
        }

        currentMonthGauge = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Achieved', 'Remaining'],
                datasets: [{
                    data: [0, 100],
                    backgroundColor: ['#b03433', '#d9d9d9'],
                    borderWidth: 0,
                    hoverOffset: 0
                }]
            },
            options: Object.assign({}, baseOptions, {
                rotation: -90,
                circumference: 180,
                cutout: '65%',
                layout: { padding: 0 },
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                }
            })
        });
    }

    initializeCurrentMonthGauge();

    /* ================= Dealer Sales by Executive ================= */
    const dealer = @json($dashboard['dealer_sales']);
    const dealerColors = dealer.values.map(function (_, i) {
        return i % 2 === 0 ? '#b03433' : '#0b2d7a';
    });

    
})();


$(document).ready(function () {
    $(".inputfilter").on("change",function(){
        loadDashboardData();
    });
    $('#employeeName').select2({
        placeholder: 'Search Employee',
        allowClear: true,
        width: '100%'
    });
    function loadDashboardData() {
        // Get all filter values
        let filters = {
            from_date: $('#fromDate').val(),
            to_date: $('#toDate').val(),
            region_id: $('#region').val(),
            employee_type_id: $('#executive').val(),
            employee_id: $('#employeeName').val()
        };
        if (
            filters.from_date &&
            filters.to_date &&
            filters.employee_id
        ) {
            $.ajax({
                url: "{{ route('sales.filterDashboard') }}",
                type: "GET",
                data: filters,
                dataType: "json",

                beforeSend: function () {
                    $('.ed-kpi-value').text('...');
                },

                success: function (response) {

                    $('#InfluencerCount').text(response.influencerCount);
                    $('#LeadWonCount').text(response.LeadWonCount);
                    $('#OpenFollowupCount').text(response.openFollowupCount);
                    $('#wonLeadCount').text(response.wonLeadCount);
                    $('#lostLeadCount').text(response.lostLeadCount);
                    $('#MonthlyTargetCount').text(response.monthlyTargetCount + ' Ton');
                    $('#AchievementCount').text(response.achievementCount + 'Ton');
                    $('#openLeadCount').text(response.openLeadCount + 'Ton');
                    $('#uniqueLeadCount').text(response.uniqueLeadCount + 'Ton');

                    $('#openInfluencerCount').text(response.openInfluencerCount + 'Ton');
                    $('#uniqueInfluencerCount').text(response.uniqueInfluencerCount + 'Ton');
                    $('#wonInfluencerCount').text(response.wonInfluencerCount + 'Ton');
                    $('#lostInfluencerCount').text(response.lostInfluencerCount + 'Ton');

                    // Quantity Donut
                    let wonQty = Number(response.wonLeadCount)+Number(response.wonInfluencerCount) || 0;
                    let lostQty = Number(response.lostLeadCount)+Number(response.lostInfluencerCount) || 0;

                    $('#qtyTotal').text((wonQty + lostQty).toFixed(2) + ' Ton');
                    $('#qtyWon').text(wonQty.toFixed(2) + ' Ton');
                    $('#qtyLost').text(lostQty.toFixed(2) + ' Ton');

                    donutChart('qtyDonut', [
                        { label: 'Won', value: wonQty, color: '#b03433' },
                        { label: 'Lost', value: lostQty, color: '#111111' }
                    ]);

                    

                    // =====================================
                    // Overall Performance Rating
                    // =====================================

                    const performance = response.performance || {};

                    // Get values from backend
                    const targetLeads = Number(performance.TargetUniqueLeads) || 0;
                    const targetVisits = Number(performance.TargetCustomerVisits) || 0;

                    const uniqueLeadQty = Number(performance.uniqueLeadCreationQty) || 0;
                    const uniqueInfluencerQty = Number(performance.uniqueinfluencerCreationQty) || 0;

                    const leadWon = Number(performance.LeadWonCount) || 0;
                    const influencerWon = Number(performance.InfluencerWonCount) || 0;

                    // 1. Leads Creation - Maximum 40%
                    const leadCreationScore = targetLeads > 0
                        ? Math.min((uniqueLeadQty / targetLeads) * 40, 40)
                        : 0;

                    // 2. Leads Won - Maximum 15%
                    const leadWonScore = Math.min((leadWon / 100) * 15, 15);

                    // 3. Influencers Won - Maximum 15%
                    const influencerWonScore = Math.min((influencerWon / 100) * 15, 15);

                    // 4. Influencer Visits - Maximum 30%
                    const influencerVisitScore = targetVisits > 0
                        ? Math.min((uniqueInfluencerQty / targetVisits) * 30, 30)
                        : 0;

                    // Calculate overall performance
                    let overallPerformance =
                        leadCreationScore +
                        leadWonScore +
                        influencerWonScore +
                        influencerVisitScore;

                    // Restrict between 0 and 100
                    overallPerformance = Math.max(0, Math.min(overallPerformance, 100));

                    // Update progress bar
                    $('#performanceBar').css('width', overallPerformance + '%');

                    // Update percentage label
                    $('#performanceBarPercentage').text(
                        overallPerformance.toFixed(1) + '%'
                    );

                    // console.log('Performance Breakdown:', {
                    //     leadCreationScore: leadCreationScore.toFixed(2),
                    //     leadWonScore: leadWonScore.toFixed(2),
                    //     influencerWonScore: influencerWonScore.toFixed(2),
                    //     influencerVisitScore: influencerVisitScore.toFixed(2),
                    //     overallPerformance: overallPerformance.toFixed(2)
                    // });

                    //performance end here

                    // Count Donut
                    let won = Number(response.LeadWonCount)+Number(response.InfluencerWonCount) || 0;
                    let open = Number(response.influencerCount)+Number(response.openFollowupCount) || 0;
                    let lost = Number(response.LeadLostCount)+Number(response.InfluencerLostCount) || 0;

                    let total = won + open + lost;

                    let wonPercent = total ? Math.round(won / total * 100) : 0;
                    let openPercent = total ? Math.round(open / total * 100) : 0;
                    let lostPercent = total ? Math.round(lost / total * 100) : 0;

                    $('#countTotal').text(total);
                    $('#countWon').text(`${won} (${wonPercent}%)`);
                    $('#countOpen').text(`${open} (${openPercent}%)`);
                    $('#countLost').text(`${lost} (${lostPercent}%)`);

                    donutChart('countDonut', [
                        { label: 'Won', value: won, color: '#b03433' },
                        { label: 'Open', value: open, color: '#0b2d7a' },
                        { label: 'Lost', value: lost, color: '#111111' }
                    ]);

                    let target = Number(response.monthlyTargetCount) || 0;
                    let achievement = Number(response.achievementCount) || 0;

                    // Calculate actual achievement percentage
                    
                    let percentage = target > 0
                    ? Math.min((achievement / target) * 100, 100)
                    : 0;

                    // Calculate remaining target
                    let remaining = Math.max(target - achievement, 0);

                    // Gauge percentage limited to 100%
                    let gaugePercentage = Math.min(percentage, 100);

                    // Update dashboard values
                    $('#currentMonthPercent').text(percentage.toFixed(1) + '%');
                    $('#currentMonthTarget').text(target.toFixed(2) + ' Ton');
                    $('#currentMonthAchieved').text(achievement.toFixed(2) + ' Ton');
                    $('#currentMonthRemaining').text(remaining.toFixed(2) + ' Ton');

                    // Update existing gauge
                    if (currentMonthGauge) {

                        currentMonthGauge.data.datasets[0].data = [
                            gaugePercentage,
                            100 - gaugePercentage
                        ];

                        currentMonthGauge.update();
                    }
                    loadDealerSalesChart(response.dealerChart);
                    loadExecutiveChart(response.executiveChart);
                    
                },

                error: function (xhr) {
                    console.error(xhr.responseText);
                }
            });
        }
        
    }

    function loadEmployees() {

        $('#employeeName').html('<option value="">All Employees</option>');

        $.ajax({
            url: "{{ route('sales.getFilterEmployees') }}",
            type: "GET",
            data: {
                region_id: $('#region').val(),
                employee_type_id: $('#executive').val()
            },
           success: function (response) {

                let options = '<option value="">All Employees</option>';

                $.each(response.employees, function (index, employee) {
                    options += `<option value="${employee.id}">${employee.name}</option>`;
                });

                $('#employeeName').html(options).trigger('change.select2');

                // Update employee count
                $('#employeeCount').text(response.employee_count);
            },
            error: function (xhr) {
                console.error(xhr.responseText);
            }
        });
    }

    // Region / Employee Type change
    $('#region, #executive').on('change', function () {
        loadEmployees();
    });

    loadEmployees();

    $("#employeeName").on("change", function () {

        var dealer_id = $(this).val();
        var from_date = $('#fromDate').val();
        var to_date = $('#toDate').val();

        if (dealer_id && from_date && to_date) {
            loadRouteOverview(dealer_id, from_date, to_date);
        }

    });
});

</script>
@endsection
