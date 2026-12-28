<?php
declare(strict_types=1);

// Profiel van de ingelogde klant (issue #40). Alle gegevens blijven gekoppeld aan zijn user-id.
class CustomerProfile
{
    private function __construct(
        private int $userId,
        private Customer $customer,
        private array $details
    ) {}

    public static function findByUserId(int $userId): ?self
    {
        $customer = Customer::findByUserId($userId);
        if ($customer === null) {
            return null;
        }

        $statement = Db::getConnection()->prepare(
            "SELECT first_name, last_name, email, phone FROM users
             WHERE id = :id AND role = 'customer' AND is_active = 1"
        );
        $statement->execute([':id' => $userId]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return new self($userId, $customer, [
            'first_name' => (string) $row['first_name'],
            'last_name' => (string) $row['last_name'],
            'email' => (string) $row['email'],
            'phone' => (string) $row['phone'],
            'street' => $customer->getStreet(),
            'house_no' => $customer->getHouseNo(),
            'postal_code' => $customer->getPostalCode(),
            'city' => $customer->getCity(),
        ]);
    }

    public function getDetails(): array
    {
        return $this->details;
    }

    public function getCustomerNo(): ?string
    {
        return $this->customer->getCustomerNo();
    }

    // Valideer eerst alle velden; bewaar login- en adresgegevens samen in één transactie.
    public function saveDetails(array $details): void
    {
        foreach ($this->details as $key => $value) {
            if (!isset($details[$key]) || !is_string($details[$key])) {
                throw new InvalidArgumentException('Vul alle gevraagde velden in.');
            }
            $details[$key] = trim($details[$key]);
            if (($key !== 'phone' && $details[$key] === '') || mb_strlen($details[$key]) > 255) {
                throw new InvalidArgumentException('Vul alle verplichte velden in (maximaal 255 tekens).');
            }
        }

        $user = new User();
        $user->setFirstName($details['first_name']);
        $user->setLastName($details['last_name']);
        $user->setEmail($details['email']);
        $user->setPhone($details['phone'] === '' ? null : $details['phone']);
        $this->customer->setStreet($details['street']);
        $this->customer->setHouseNo($details['house_no']);
        $this->customer->setPostalCode($details['postal_code']);
        $this->customer->setCity($details['city']);

        $connection = Db::getConnection();
        $connection->beginTransaction();
        try {
            $statement = $connection->prepare(
                "UPDATE users SET first_name = :first, last_name = :last, email = :email, phone = :phone
                 WHERE id = :id AND role = 'customer' AND is_active = 1"
            );
            $statement->execute([
                ':first' => $user->getFirstName(), ':last' => $user->getLastName(),
                ':email' => $user->getEmail(), ':phone' => $user->getPhone(), ':id' => $this->userId,
            ]);
            $this->customer->save();
            $connection->commit();
        } catch (Throwable $e) {
            $connection->rollBack();
            if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
                throw new InvalidArgumentException('Dit e-mailadres is al in gebruik.');
            }
            throw $e;
        }
    }

    public function getVehicles(): array
    {
        return Vehicle::findByCustomer((int) $this->customer->getId());
    }

    public function addVehicle(array $data): void
    {
        $vehicle = new Vehicle();
        $vehicle->setCustomerId((int) $this->customer->getId());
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

        foreach ($this->getVehicles() as $existing) {
            if (strtoupper(preg_replace('/\s+/', '', $existing->getLicencePlate())) === $vehicle->getLicencePlate()) {
                throw new InvalidArgumentException('Je hebt dit voertuig al toegevoegd.');
            }
        }
        $vehicle->save();
        // Een voertuig registreren is geen aankoop van extra dekking; dit wijzigt geen abonnement of factuur.
    }

    public function removeVehicle(string $identifier): void
    {
        $id = filter_var($identifier, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new InvalidArgumentException('Ongeldig voertuig.');
        }
        // Verwijder uitsluitend voertuigen van de ingelogde klant.
        $statement = Db::getConnection()->prepare('DELETE FROM vehicle WHERE id = :id AND fk_customer_id = :customer');
        try {
            $statement->execute([':id' => $id, ':customer' => $this->customer->getId()]);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new InvalidArgumentException('Dit voertuig is nog gekoppeld aan een abonnement of andere gegevens. Neem contact op met PechPilot om het te verwijderen.');
            }
            throw $e;
        }
        if ($statement->rowCount() !== 1) {
            throw new InvalidArgumentException('Dit voertuig is niet gevonden in je profiel.');
        }
    }

    public function getSubscription(): ?Subscription
    {
        // Toon bij voorkeur het huidige actieve abonnement, anders het meest recente.
        $statement = Db::getConnection()->prepare(
            "SELECT id, fk_customer_id, status, start_date, end_date, included_calls
             FROM subscription WHERE fk_customer_id = :customer
             ORDER BY CASE WHEN status = 'active' AND NOW() BETWEEN start_date AND end_date THEN 0 ELSE 1 END,
                      start_date DESC, id DESC LIMIT 1"
        );
        $statement->execute([':customer' => $this->customer->getId()]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        return new Subscription(
            (int) $row['id'], (int) $row['fk_customer_id'], $row['status'] ?? 'inactive',
            $row['start_date'] ? new DateTimeImmutable($row['start_date']) : null,
            $row['end_date'] ? new DateTimeImmutable($row['end_date']) : null,
            $row['included_calls'] === null ? null : (int) $row['included_calls']
        );
    }
}
