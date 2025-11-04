<?php

namespace App\Modules\HealthMonitor\Http\Controllers;

use App\Modules\HealthMonitor\Facades\HealthMonitor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HealthMonitorController extends Controller
{
    /**
     * Show the health monitor dashboard
     */
    public function dashboard()
    {
        $overview = HealthMonitor::getHealthOverview();
        $status = HealthMonitor::getStatus();
        $recentMetrics = HealthMonitor::getRecentMetrics(60);

        // Ensure all required keys exist in status array
        $status = array_merge([
            'enabled' => false,
            'telegram_configured' => false,
            'discord_configured' => false,
            'total_checks' => 0,
            'total_alerts' => 0,
            'total_metrics' => 0,
            'last_check' => null,
        ], $status);

        return view('healthmonitor::dashboard', compact('overview', 'status', 'recentMetrics'));
    }

    /**
     * Show health status
     */
    public function status()
    {
        $overview = HealthMonitor::getHealthOverview();
        $history = HealthMonitor::getHealthHistory(null, 24);

        return response()->json([
            'overview' => $overview,
            'history' => $history,
        ]);
    }

    /**
     * Show metrics
     */
    public function metrics(Request $request)
    {
        $minutes = $request->get('minutes', 60);
        $metrics = HealthMonitor::getRecentMetrics($minutes);

        return response()->json($metrics);
    }

    /**
     * Show alerts
     */
    public function alerts(Request $request)
    {
        $days = $request->get('days', 7);
        $alerts = HealthMonitor::getAlertHistory($days);

        return response()->json($alerts);
    }

    /**
     * Test notifications
     */
    public function testNotification(Request $request)
    {
        try {
            $results = HealthMonitor::testNotifications();

            return response()->json([
                'success' => true,
                'message' => 'Test notifications sent',
                'results' => $results,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send test notifications: ' . $e->getMessage(),
            ], 500);
        }
    }
}
