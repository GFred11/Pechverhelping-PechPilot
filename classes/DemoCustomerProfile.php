<?php
declare(strict_types=1);

// Tijdelijke mock voor issue #40. Nooit queries uitvoeren of echte klantgegevens lezen.
class DemoCustomerProfile
{
    private const DETAILS = [
        'first_name' => 'Lotte', 'last_name' => 'Janssens',
        'email' => 'lotte@example.test', 'phone' => '0470123456',
        'street' => 'Voorbeeldstraat', 'house_no' => '10', 'postal_code' => '2800', 'city' => 'Mechelen',
    ];
    private const VEHICLES = [
        ['licence_plate' => '1-ABC-234', 'brand' => 'Volkswagen', 'model' => 'Golf', 'year' => '2019', 'fuel_type' => 'gasoline', 'vehicle_type' => 'hatchback'],
        ['licence_plate' => '2-XYZ-987', 'brand' => 'Toyota', 'model' => 'Yaris', 'year' => '2022', 'fuel_type' => 'gasoline', 'vehicle_type' => 'hatchback'],
    ];

    // Alleen vanaf een rechtstreekse loopbackverbinding, nooit via de publieke website.
    public static function isLocalRequest(): bool
    {
        $loopback = ['127.0.0.1', '::1', '::ffff:127.0.0.1'];
        $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
        return in_array($_SERVER['REMOTE_ADDR'] ?? '', $loopback, true)
            && in_array($_SERVER['SERVER_ADDR'] ?? '', $loopback, true)
            && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]+)?$/', $host) === 1;
    }

    public function getDetails(): array
    {
        return $_SESSION['demo_profile_details'] ?? self::DETAILS;
    }

    public function getCustomerNo(): string
    {
        return 'PP-DEMO';
    }

    public function saveDetails(array $details): void
    {
        foreach (array_keys(self::DETAILS) as $key) {
            if (!isset($details[$key]) || !is_string($details[$key])) {
                throw new InvalidArgumentException('Vul de gevraagde velden in.');
            }
            $details[$key] = trim($details[$key]);
            if (($key !== 'phone' && $details[$key] === '') || mb_strlen($details[$key]) > 255) {
                throw new InvalidArgumentException('Vul alle verplichte velden in.');
            }
        }
        // Dezelfde validatie als bij echte profielen, zonder save() op de databaseobjecten.
        $user = new User();
        $user->setFirstName($details['first_name']);
        $user->setLastName($details['last_name']);
        $user->setEmail($details['email']);
        $user->setPhone($details['phone'] === '' ? null : $details['phone']);
        $customer = new Customer();
        $customer->setStreet($details['street']);
        $customer->setHouseNo($details['house_no']);
        $customer->setPostalCode($details['postal_code']);
        $customer->setCity($details['city']);
        $details['email'] = $user->getEmail();
        $details['phone'] = $user->getPhone() ?? '';
        $_SESSION['demo_profile_details'] = array_intersect_key($details, self::DETAILS);
    }

    private function vehicleFromData(array $data): Vehicle
    {
        $vehicle = new Vehicle();
        $vehicle->setLicencePlate($data['licence_plate']);
        $vehicle->setBrand($data['brand']);
        $vehicle->setModel($data['model']);
        if (mb_strlen($vehicle->getBrand()) > 255 || mb_strlen($vehicle->getModel()) > 255) {
            throw new InvalidArgumentException('Merk en model mogen maximaal 255 tekens bevatten.');
        }
        if ($data['year'] !== '' && !preg_match('/^[0-9]{4}$/', $data['year'])) {
            throw new InvalidArgumentException('Vul een geldig bouwjaar in.');
        }
        $vehicle->setYear($data['year'] === '' ? null : (int) $data['year']);
        $vehicle->setFuelType($data['fuel_type']);
        $vehicle->setVehicleType($data['vehicle_type']);
        return $vehicle;
    }

    public function getVehicles(): array
    {
        return array_map(fn(array $data): Vehicle => $this->vehicleFromData($data), $_SESSION['demo_profile_vehicles'] ?? self::VEHICLES);
    }

    public function addVehicle(array $data): void
    {
        $vehicle = $this->vehicleFromData($data);
        foreach ($this->getVehicles() as $existing) {
            if ($existing->getLicencePlate() === $vehicle->getLicencePlate()) {
                throw new InvalidArgumentException('Je hebt dit voertuig al toegevoegd.');
            }
        }
        $data['licence_plate'] = $vehicle->getLicencePlate();
        $_SESSION['demo_profile_vehicles'] ??= self::VEHICLES;
        $_SESSION['demo_profile_vehicles'][] = $data;
    }

    public function removeVehicle(string $identifier): void
    {
        $vehicles = $_SESSION['demo_profile_vehicles'] ?? self::VEHICLES;
        foreach ($vehicles as $index => $data) {
            if ($this->vehicleFromData($data)->getLicencePlate() === $identifier) {
                unset($vehicles[$index]);
                $_SESSION['demo_profile_vehicles'] = array_values($vehicles);
                return;
            }
        }
        throw new InvalidArgumentException('Dit voertuig is niet gevonden in je profiel.');
    }

    public function getSubscription(): Subscription
    {
        return new Subscription(null, null, 'active', new DateTimeImmutable('-30 days'), new DateTimeImmutable('+335 days'), 3);
    }
}
