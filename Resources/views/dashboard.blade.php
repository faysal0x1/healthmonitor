<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Monitor Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .card {
            background: white;
            padding: 20px;
            margin: 10px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            color: white;
            font-size: 12px;
        }

        .status.healthy {
            background: #28a745;
        }

        .status.warning {
            background: #ffc107;
            color: #000;
        }

        .status.critical {
            background: #dc3545;
        }

        .metric {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
        }

        .metric-value {
            font-weight: bold;
        }

        .refresh-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
        }

        .refresh-btn:hover {
            background: #0056b3;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Health Monitor Dashboard</h1>

        <div class="card">
            <h2>Overall Status</h2>
            <div class="status {{ $overview['overall_status'] }}">
                {{ ucfirst($overview['overall_status']) }}
            </div>
            <p>Last updated: {{ now()->format('Y-m-d H:i:s') }}</p>
            <button class="refresh-btn" onclick="refreshData()">Refresh</button>
        </div>

        <div class="card">
            <h2>Health Checks</h2>
            @foreach ($overview['checks'] as $checkName => $check)
                <div class="metric">
                    <span>{{ ucfirst(str_replace('_', ' ', $checkName)) }}</span>
                    <div>
                        <span class="status {{ $check['status'] }}">{{ ucfirst($check['status']) }}</span>
                        <span style="margin-left: 10px;">{{ $check['message'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card">
            <h2>Recent Metrics</h2>
            @if (count($recentMetrics) > 0)
                @foreach ($recentMetrics as $metricName => $metric)
                    <div class="metric">
                        <span>{{ ucfirst(str_replace('_', ' ', $metricName)) }}</span>
                        <span class="metric-value">{{ number_format($metric['latest'], 2) }}</span>
                    </div>
                @endforeach
            @else
                <p>No recent metrics available</p>
            @endif
        </div>

        <div class="card">
            <h2>Module Status</h2>
            <div class="metric">
                <span>Module Enabled</span>
                <span class="metric-value">{{ $status['enabled'] ? 'Yes' : 'No' }}</span>
            </div>
            <div class="metric">
                <span>Telegram Configured</span>
                <span class="metric-value">{{ $status['telegram_configured'] ? 'Yes' : 'No' }}</span>
            </div>
            <div class="metric">
                <span>Discord Configured</span>
                <span class="metric-value">{{ $status['discord_configured'] ? 'Yes' : 'No' }}</span>
            </div>
            <div class="metric">
                <span>Total Checks</span>
                <span class="metric-value">{{ $status['total_checks'] }}</span>
            </div>
            <div class="metric">
                <span>Total Alerts</span>
                <span class="metric-value">{{ $status['total_alerts'] }}</span>
            </div>
        </div>

        <div class="card">
            <h2>Actions</h2>
            <button class="refresh-btn" onclick="testNotifications()">Test Notifications</button>
            <button class="refresh-btn" onclick="cleanup()">Cleanup Old Data</button>
        </div>
    </div>

    <script>
        function refreshData() {
            location.reload();
        }

        function testNotifications() {
            fetch('{{ route('health-monitor.test-notification') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                    },
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        }

        function cleanup() {
            if (confirm('Are you sure you want to cleanup old data?')) {
                fetch('/api/health-monitor/cleanup', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json',
                        },
                    })
                    .then(response => response.json())
                    .then(data => {
                        alert(data.message);
                    })
                    .catch(error => {
                        alert('Error: ' + error.message);
                    });
            }
        }

        // Auto-refresh every 30 seconds
        setInterval(refreshData, 30000);
    </script>
</body>

</html>
