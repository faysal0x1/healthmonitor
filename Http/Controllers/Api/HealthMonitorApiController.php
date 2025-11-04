<?php

namespace App\Modules\HealthMonitor\Http\Controllers\Api;

use App\Modules\HealthMonitor\Facades\HealthMonitor;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HealthMonitorApiController extends Controller
{
    /**
     * Get module status
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => HealthMonitor::getStatus(),
        ]);
    }

    /**
     * Get current health overview
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => HealthMonitor::getHealthOverview(),
        ]);
    }

    /**
     * Get recent metrics
     */
    public function metrics(Request $request): JsonResponse
    {
        $minutes = $request->get('minutes', 60);

        return response()->json([
            'success' => true,
            'data' => HealthMonitor::getRecentMetrics($minutes),
        ]);
    }

    /**
     * Get health check history
     */
    public function history(Request $request): JsonResponse
    {
        $checkName = $request->get('check_name');
        $hours = $request->get('hours', 24);

        return response()->json([
            'success' => true,
            'data' => HealthMonitor::getHealthHistory($checkName, $hours),
        ]);
    }

    /**
     * Get alert history
     */
    public function alerts(Request $request): JsonResponse
    {
        $days = $request->get('days', 7);

        return response()->json([
            'success' => true,
            'data' => HealthMonitor::getAlertHistory($days),
        ]);
    }

    /**
     * Test notifications
     */
    public function testNotification(Request $request): JsonResponse
    {
        $channel = $request->get('channel', 'all');

        try {
            $results = HealthMonitor::testNotifications();

            return response()->json([
                'success' => true,
                'message' => 'Test notifications sent',
                'data' => $results,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send test notifications: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cleanup old data
     */
    public function cleanup(): JsonResponse
    {
        try {
            HealthMonitor::cleanup();

            return response()->json([
                'success' => true,
                'message' => 'Cleanup completed successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Cleanup failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
