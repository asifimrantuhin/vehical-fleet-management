<?php

namespace App\Jobs;

use App\Models\Vehicle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $vehicleId;
    protected $dateFrom;
    protected $dateTo;
    protected $userId;

    public function __construct(int $vehicleId, string $dateFrom, string $dateTo, int $userId)
    {
        $this->vehicleId = $vehicleId;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
        $this->userId = $userId;
    }

    public function handle(): void
    {
        try {
            $vehicle = Vehicle::findOrFail($this->vehicleId);
            
            // Generate report data
            $reportData = [
                'vehicle' => $vehicle->registration_number,
                'period' => [
                    'from' => $this->dateFrom,
                    'to' => $this->dateTo,
                ],
                'trips' => $vehicle->trips()
                    ->whereBetween('trip_date', [$this->dateFrom, $this->dateTo])
                    ->where('status', 'completed')
                    ->count(),
                'total_distance' => $vehicle->trips()
                    ->whereBetween('trip_date', [$this->dateFrom, $this->dateTo])
                    ->where('status', 'completed')
                    ->sum('distance_km'),
                'total_expenses' => $vehicle->expenses()
                    ->whereBetween('expense_date', [$this->dateFrom, $this->dateTo])
                    ->sum('amount'),
            ];

            // Save report to storage (in real implementation, generate PDF/Excel)
            $filename = "reports/vehicle_{$this->vehicleId}_{$this->dateFrom}_{$this->dateTo}.json";
            Storage::disk('local')->put($filename, json_encode($reportData));

            Log::info('Report generated', [
                'vehicle_id' => $this->vehicleId,
                'filename' => $filename,
            ]);

            // In real implementation, send notification to user with report link
        } catch (\Exception $e) {
            Log::error('Error generating report', [
                'error' => $e->getMessage(),
                'vehicle_id' => $this->vehicleId,
            ]);
            throw $e;
        }
    }
}

