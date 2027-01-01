<?php
/**
 * Vehicle Service
 *
 * Business logic for vehicle management.
 * Now correctly handles optional category and
 * gives accurate error messages for integrity violations.
 */

namespace App\Services;

require_once __DIR__ . '/../Repositories/VehicleRepository.php';
require_once __DIR__ . '/../Models/Vehicle.php';
require_once __DIR__ . '/../../includes/validation.php';

use App\Repositories\VehicleRepository;
use App\Models\Vehicle;

class VehicleService
{
    private VehicleRepository $vehicleRepo;

    public function __construct()
    {
        $this->vehicleRepo = new VehicleRepository();
    }

    public function getVehicles(array $filters = [], int $page = 1, int $perPage = 20, string $sortBy = 'id', string $order = 'asc'): array
    {
        return $this->vehicleRepo->getAll($filters, $page, $perPage, $sortBy, $order);
    }

    public function getVehicleById(int $id): ?Vehicle
    {
        return $this->vehicleRepo->findById($id);
    }

    public function createVehicle(array $data): array
    {
        $errors = \Validator::vehicleData($data);
        if (!empty($errors)) {
            return ['success' => false, 'vehicle' => null, 'errors' => $errors];
        }

        // Convert empty category to null – avoids inserting 0
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;

        $vehicle = new Vehicle(
            brand:              $data['brand'],
            model:              $data['model'],
            year:               (int)$data['year'],
            registrationNumber: $data['registration_number'],
            categoryId:         $categoryId,
            transmission:       $data['transmission'] ?? 'manual',
            fuelType:           $data['fuel_type'] ?? 'petrol',
            seats:              (int)($data['seats'] ?? 5),
            doors:              (int)($data['doors'] ?? 4),
            description:        $data['description'] ?? null,
            dailyPrice:         (float)$data['daily_price'],
            status:             $data['status'] ?? 'active',
            imagePath:          $data['image_path'] ?? null,
        );

        try {
            $newId = $this->vehicleRepo->create($vehicle);
            $vehicle->setId($newId);
            return ['success' => true, 'vehicle' => $vehicle, 'errors' => []];
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                // Check if the error is really about duplicate registration
                if (stripos($e->getMessage(), 'uq_vehicles_registration') !== false ||
                    stripos($e->getMessage(), 'registration_number') !== false) {
                    return [
                        'success' => false,
                        'vehicle' => null,
                        'errors'  => ['registration_number' => 'A vehicle with this registration number already exists.'],
                    ];
                }
                // Foreign key or other constraint violation
                return [
                    'success' => false,
                    'vehicle' => null,
                    'errors'  => ['system' => 'A database constraint was violated. Please check all required fields.'],
                ];
            }
            throw $e;
        }
    }

    public function updateVehicle(Vehicle $vehicle, array $data): array
    {
        $validationData = array_merge($vehicle->toArray(), $data);
        $errors = \Validator::vehicleData($validationData, true);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if (isset($data['brand'])) $vehicle->setBrand($data['brand']);
        if (isset($data['model'])) $vehicle->setModel($data['model']);
        if (isset($data['year'])) $vehicle->setYear((int)$data['year']);
        if (isset($data['registration_number'])) $vehicle->setRegistrationNumber($data['registration_number']);
        if (array_key_exists('category_id', $data)) {
            $vehicle->setCategoryId($data['category_id'] ? (int)$data['category_id'] : null);
        }
        if (isset($data['transmission'])) $vehicle->setTransmission($data['transmission']);
        if (isset($data['fuel_type'])) $vehicle->setFuelType($data['fuel_type']);
        if (isset($data['seats'])) $vehicle->setSeats((int)$data['seats']);
        if (isset($data['doors'])) $vehicle->setDoors((int)$data['doors']);
        if (isset($data['description'])) $vehicle->setDescription($data['description']);
        if (isset($data['daily_price'])) $vehicle->setDailyPrice((float)$data['daily_price']);
        if (isset($data['status'])) $vehicle->setStatus($data['status']);
        if (isset($data['image_path'])) {
            $vehicle->setImagePath($data['image_path']);
        }

        try {
            $this->vehicleRepo->update($vehicle);
            return ['success' => true, 'errors' => []];
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                if (stripos($e->getMessage(), 'uq_vehicles_registration') !== false ||
                    stripos($e->getMessage(), 'registration_number') !== false) {
                    return ['success' => false, 'errors' => ['registration_number' => 'A vehicle with this registration number already exists.']];
                }
                return ['success' => false, 'errors' => ['system' => 'A database constraint was violated.']];
            }
            throw $e;
        }
    }

    public function deactivateVehicle(int $id): bool
    {
        return $this->vehicleRepo->delete($id);
    }

    /**
     * Remove the current vehicle image.
     *
     * 1. Loads the vehicle.
     * 2. Deletes the physical file (if it exists and is inside VEHICLE_UPLOADS_DIR).
     * 3. Clears the image_path in the database.
     *
     * @param int $vehicleId
     * @return bool True on success, false if vehicle not found.
     */
    public function removeVehicleImage(int $vehicleId): bool
    {
        $vehicle = $this->vehicleRepo->findById($vehicleId);
        if (!$vehicle) {
            return false;
        }

        $currentPath = $vehicle->getImagePath();
        if ($currentPath) {
            $absolutePath = VEHICLE_UPLOADS_DIR . basename($currentPath);
            if (strpos(realpath($absolutePath), realpath(VEHICLE_UPLOADS_DIR)) === 0) {
                if (file_exists($absolutePath)) {
                    @unlink($absolutePath);
                }
            }
        }

        $vehicle->setImagePath(null);
        return $this->vehicleRepo->update($vehicle);
    }
}