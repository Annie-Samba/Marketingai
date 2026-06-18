<html><head>
    <meta charset="utf-8">
    <title>{{ $report->title }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #333;
        }
        .header {
            background: #2563eb;
            color: white;
            padding: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .header .meta {
            margin-top: 10px;
            font-size: 11px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        .metric-card {
            border: 1px solid #e5e7eb;
            padding: 15px;
            border-radius: 8px;
        }
        .metric-card .label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
        }
        .metric-card .value {
            font-size: 20px;
            font-weight: bold;
            color: #1f2937;
            margin-top: 5px;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            margin: 30px 0 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #2563eb;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th {
            background: #f3f4f6;
            padding: 10px;
            text-align: left;
            font-size: 10px;
            border-bottom: 2px solid #d1d5db;
        }
        table td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11px;
        }
        .insight {
            padding: 12px;
            margin-bottom: 10px;
            border-left: 4px solid;
            background: #f9fafb;
        }
        .insight.success { border-color: #10b981; }
        .insight.warning { border-color: #f59e0b; }
        .insight.alert { border-color: #ef4444; }
        .insight.info { border-color: #3b82f6; }
        .insight .title {
            font-weight: bold;
            margin-bottom: 5px;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 10px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $report->title }}</h1>
        <div class="meta">
            Generated on {{ $content['generated_at'] }} | 
            {{ $content['summary']['total_campaigns'] }} campaigns analyzed
        </div>
    </div>

    <h2 class="section-title">Executive Summary</h2>
    
    <div class="summary-grid">
        <div class="metric-card">
            <div class="label">Total Spend</div>
            <div class="value">KES {{ number_format($content['summary']['total_spend'], 2) }}</div>
        </div>
        <div class="metric-card">
            <div class="label">Total Conversions</div>
            <div class="value">{{ number_format($content['summary']['total_conversions']) }}</div>
        </div>
        <div class="metric-card">
            <div class="label">ROI</div>
            <div class="value">{{ $content['summary']['roi'] }}%</div>
        </div>
        <div class="metric-card">
            <div class="label">Avg CTR</div>
            <div class="value">{{ $content['summary']['avg_ctr'] }}%</div>
        </div>
        <div class="metric-card">
            <div class="label">Avg CPC</div>
            <div class="value">KES {{ number_format($content['summary']['avg_cpc'], 2) }}</div>
        </div>
        <div class="metric-card">
            <div class="label">Avg CPA</div>
            <div class="value">KES {{ number_format($content['summary']['avg_cpa'], 2) }}</div>
        </div>
    </div>

    <h2 class="section-title">Key Insights</h2>
    
    @foreach($content['insights'] as $insight)
        <div class="insight {{ $insight['type'] }}">
            <div class="title">{{ $insight['title'] }}</div>
            <div>{{ $insight['message'] }}</div>
        </div>
    @endforeach

    <h2 class="section-title">Campaign Performance Details</h2>
    
    
            @foreach($content['campaigns'] as $campaign)
                
            @endforeach
        <table>
        <thead>
            <tr>
                <th>Campaign Name</th>
                <th>Platform</th>
                <th>Status</th>
                <th>Spend</th>
                <th>Conversions</th>
                <th>CTR</th>
                <th>CPA</th>
                <th>ROI</th>
            </tr>
        </thead>
        <tbody><tr>
                    <td>{{ $campaign['name'] }}</td>
                    <td>{{ ucfirst($campaign['platform']) }}</td>
                    <td>{{ ucfirst($campaign['status']) }}</td>
                    <td>KES {{ number_format($campaign['metrics']['spend'], 2) }}</td>
                    <td>{{ $campaign['metrics']['conversions'] }}</td>
                    <td>{{ $campaign['metrics']['ctr'] }}%</td>
                    <td>KES {{ number_format($campaign['metrics']['cpa'], 2) }}</td>
                    <td>{{ number_format($campaign['metrics']['roi'], 1) }}%</td>
                </tr></tbody>
    </table>

    <div class="footer">
        <p>Generated by Marketing AI Assistant | Confidential Report</p>
        <p>© {{ date('Y') }} - Data Protection Act Compliant</p>
    </div>

</body></html>