<?php
/**
 * Pricing Service
 *
 * Centralised rental price calculation.
 *
 * Rules (precedence):
 *   vehicle‑specific rule > category‑specific rule > global rule > vehicle base daily price.
 *
 * Date policy:
 *   Rental period is [pickup_date, return_date). The return date is not charged.
 *
 * Client‑side estimates are never trusted; the server ALWAYS recalculates
 * the final price during booking creation.
 */

namespace App\Services;

require_once __DIR__ . '/../Repositories/PricingRepository.php';
require_once __DIR__ . '/../Repositories/VehicleRepository.php';
require_once __DIR__ . '/../../includes/config.php';

use App\Repositories\PricingRepository;
use App\Repositories\VehicleRepository;
use DateTime;
use DateInterval;
use DatePeriod;

class PricingService
{
    private PricingRepository $pricingRepo;
    private VehicleRepository $vehicleRepo;

    public function __construct()
    {
        $this->pricingRepo = new PricingRepository();
        $this->vehicleRepo = new VehicleRepository();
    }

    /**
     * Calculate the full price breakdown for a rental.
     *
     * @param int    $vehicleId
     * @param string $pickupDate       Y‑m‑d (inclusive)
     * @param string $returnDate       Y‑m‑d (exclusive)
     * @param float  $discount         Positive amount to subtract (default 0)
     * @param float  $additionalCharges Extra charges (insurance, equipment, etc.)
     * @param float  $manualAdjustment  Admin manual override (+/‑); only available in admin.
     * @return array [
     *   'base_price'         => float,
     *   'discount'           => float,
     *   'additional_charges' => float,
     *   'manual_adjustment'  => float,
     *   'total_price'        => float,
     *   'rental_days'        => int,
     *   'currency'           => string
     * ]
     * @throws \InvalidArgumentException if vehicle not found.
     */
    public function calculatePrice(
        int $vehicleId,
        string $pickupDate,
        string $returnDate,
        float $discount = 0.0,
        float $additionalCharges = 0.0,
        float $manualAdjustment = 0.0
    ): array {
        $vehicle = $this->vehicleRepo->findById($vehicleId);
        if (!$vehicle) {
            throw new \InvalidArgumentException('Vehicle not found.');
        }

        $categoryId     = $vehicle->getCategoryId();
        $baseDailyPrice = $vehicle->getDailyPrice();

        // Iterate over each rental day (pickup inclusive, return exclusive)
        $start    = new DateTime($pickupDate);
        $end      = new DateTime($returnDate);
        $interval = new DateInterval('P1D');
        $period   = new DatePeriod($start, $interval, $end);

        $totalBase = 0.0;
        foreach ($period as $day) {
            $totalBase += $this->getDailyRateForDate(
                $vehicleId,
                $categoryId,
                $baseDailyPrice,
                $day->format('Y-m-d')
            );
        }

        $rentalDays = iterator_count($period);

        // Discount cannot exceed base price (no negative totals from discount alone)
        $discount = min($discount, $totalBase);

        // Compute total
        $total = $totalBase - $discount + $additionalCharges + $manualAdjustment;
        $total = max(0, $total);   // never negative

        $decimals = defined('PRICE_DECIMALS') ? PRICE_DECIMALS : 2;

        return [
            'base_price'         => round($totalBase, $decimals),
            'discount'           => round($discount, $decimals),
            'additional_charges' => round($additionalCharges, $decimals),
            'manual_adjustment'  => round($manualAdjustment, $decimals),
            'total_price'        => round($total, $decimals),
            'rental_days'        => $rentalDays,
            'currency'           => defined('CURRENCY_CODE') ? CURRENCY_CODE : 'USD',
        ];
    }

    /**
     * Effective daily rate for a specific vehicle on a specific date.
     *
     * Applies the highest‑precedence matching pricing rule:
     *  1. vehicle‑specific rule (override or multiplier)
     *  2. category‑specific rule
     *  3. global rule
     *  4. vehicle base daily price
     *
     * @param int      $vehicleId
     * @param int|null $categoryId
     * @param float    $basePrice
     * @param string   $date       Y‑m‑d
     * @return float
     */
    private function getDailyRateForDate(
        int $vehicleId,
        ?int $categoryId,
        float $basePrice,
        string $date
    ): float {
        $rules = $this->pricingRepo->findForVehicleAndDate($vehicleId, $categoryId, $date);

        if (empty($rules)) {
            return $basePrice;
        }

        // Rules are ordered: vehicle first, then category, then global.
        $rule = $rules[0];

        if ($rule->getDailyPriceOverride() !== null) {
            return $rule->getDailyPriceOverride();
        }

        return $basePrice * $rule->getMultiplier();
    }
}