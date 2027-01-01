<?php
/**
 * Customer Service
 *
 * Business logic for customer management.
 * Shared by admin and public website.
 */

namespace App\Services;

require_once __DIR__ . '/../Repositories/CustomerRepository.php';
require_once __DIR__ . '/../Models/Customer.php';
require_once __DIR__ . '/../../includes/validation.php';

use App\Repositories\CustomerRepository;
use App\Models\Customer;

class CustomerService
{
    private CustomerRepository $customerRepo;

    public function __construct()
    {
        $this->customerRepo = new CustomerRepository();
    }

    /**
     * Retrieve paginated customers with optional filters.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @param string $sortBy
     * @param string $order
     * @return array
     */
    public function getCustomers(array $filters = [], int $page = 1, int $perPage = 20, string $sortBy = 'id', string $order = 'asc'): array
    {
        return $this->customerRepo->getAll($filters, $page, $perPage, $sortBy, $order);
    }

    /**
     * Find a customer by ID.
     *
     * @param int $id
     * @return Customer|null
     */
    public function getCustomerById(int $id): ?Customer
    {
        return $this->customerRepo->findById($id);
    }

    /**
     * Create a new customer after validation.
     *
     * @param array $data Raw input data (e.g., $_POST).
     * @return array ['success' => bool, 'customer' => Customer|null, 'errors' => array]
     */
    public function createCustomer(array $data): array
    {
        $errors = \Validator::customerData($data);

        if (!empty($errors)) {
            return [
                'success'  => false,
                'customer' => null,
                'errors'   => $errors,
            ];
        }

        // Build customer model
        $customer = new Customer(
            firstName:            $data['first_name'],
            lastName:             $data['last_name'],
            email:                $data['email'],
            phone:                $data['phone'] ?? null,
            address:              $data['address'] ?? null,
            dateOfBirth:          $data['date_of_birth'] ?? null,
            drivingLicenseNumber: $data['driving_license_number'] ?? null,
            drivingLicenseExpiry: $data['driving_license_expiry'] ?? null,
            verificationStatus:   'pending', // always start as pending
            notes:                $data['notes'] ?? null,
            status:               'active',
        );

        $newId = $this->customerRepo->create($customer);
        $customer->setId($newId);

        return [
            'success'  => true,
            'customer' => $customer,
            'errors'   => [],
        ];
    }

    /**
     * Update an existing customer after validation.
     *
     * @param Customer $customer The existing customer to update.
     * @param array    $data     New input data.
     * @return array ['success' => bool, 'errors' => array]
     */
    public function updateCustomer(Customer $customer, array $data): array
    {
        // For update, validate only fields that are present
        $validationData = array_merge($customer->toArray(), $data);
        $errors = \Validator::customerData($validationData, true);

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors'  => $errors,
            ];
        }

        // Update properties from data
        if (isset($data['first_name'])) $customer->setFirstName($data['first_name']);
        if (isset($data['last_name'])) $customer->setLastName($data['last_name']);
        if (isset($data['email'])) $customer->setEmail($data['email']);
        if (array_key_exists('phone', $data)) $customer->setPhone($data['phone']);
        if (array_key_exists('address', $data)) $customer->setAddress($data['address']);
        if (array_key_exists('date_of_birth', $data)) $customer->setDateOfBirth($data['date_of_birth']);
        if (array_key_exists('driving_license_number', $data)) $customer->setDrivingLicenseNumber($data['driving_license_number']);
        if (array_key_exists('driving_license_expiry', $data)) $customer->setDrivingLicenseExpiry($data['driving_license_expiry']);
        if (array_key_exists('notes', $data)) $customer->setNotes($data['notes']);
        if (isset($data['status'])) $customer->setStatus($data['status']);

        // Verification status can only be changed by admin via a dedicated method
        // but if admin sends it, we allow it.
        if (isset($data['verification_status'])) {
            $customer->setVerificationStatus($data['verification_status']);
        }

        $this->customerRepo->update($customer);

        return [
            'success' => true,
            'errors'  => [],
        ];
    }

    /**
     * Change the verification status of a customer.
     *
     * @param int    $customerId
     * @param string $status      'pending', 'verified', 'rejected'
     * @return bool True if updated.
     */
    public function verifyCustomer(int $customerId, string $status): bool
    {
        if (!in_array($status, ['pending', 'verified', 'rejected'], true)) {
            return false;
        }

        $customer = $this->customerRepo->findById($customerId);
        if (!$customer) {
            return false;
        }

        $customer->setVerificationStatus($status);
        return $this->customerRepo->update($customer);
    }

    /**
     * Deactivate a customer (soft‑delete).
     *
     * @param int $id
     * @return bool
     */
    public function deactivateCustomer(int $id): bool
    {
        return $this->customerRepo->delete($id);
    }
}