<?php
declare(strict_types=1);

// Een voertuig van een klant (tabel `vehicle`). `customerId` koppelt het aan een Customer.
//
// Voorbeeld:
//   $vehicle = new Vehicle();
//   $vehicle->setCustomerId($customer->getId());
//   $vehicle->setLicencePlate('1-abc-123');   // wordt 1-ABC-123; leeg → Exception
//   $vehicle->save();
class Vehicle
{
    // Dezelfde waarden als de kolommen fuel_type en vehicle_type in de database.
    private const FUEL_TYPES = ['electricity', 'gasoline', 'diesel', 'LPG', 'CNG', 'none'];
    private const VEHICLE_TYPES = ['sedan', 'hatchback', 'SUV', 'coupe', 'estate car', 'MPV', 'motorcycle', 'quad', 'none'];
    private const MIN_YEAR = 1900; // oldtimers (O-plaat) moeten ook kunnen

    private ?int $id = null;
    private ?int $customerId = null;
    private string $licencePlate = '';
    private string $brand = '';
    private string $model = '';
    private ?int $year = null;
    private string $fuelType = 'none';
    private string $vehicleType = 'none';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        if ($id !== null && $id < 1) {
            throw new InvalidArgumentException('Een id is altijd 1 of hoger.');
        }
        $this->id = $id;
    }

    public function getCustomerId(): ?int
    {
        return $this->customerId;
    }

    public function setCustomerId(int $customerId): void
    {
        if ($customerId < 1) {
            throw new InvalidArgumentException('Een voertuig moet bij een klant horen.');
        }
        $this->customerId = $customerId;
    }

    public function getLicencePlate(): string
    {
        return $this->licencePlate;
    }

    // Alle spaties en tabs weg en hoofdletters: " 1-abc 123 " wordt "1-ABC123".
    public function setLicencePlate(string $plate): void
    {
        $plate = mb_strtoupper((string) preg_replace('/\s+/u', '', $plate));
        if ($plate === '') {
            throw new InvalidArgumentException('Nummerplaat mag niet leeg zijn.');
        }
        if (mb_strlen($plate) > 15) {
            throw new InvalidArgumentException('Nummerplaat is te lang.');
        }
        $this->licencePlate = $plate;
    }

    public function getBrand(): string
    {
        return $this->brand;
    }

    public function setBrand(string $brand): void
    {
        $brand = trim($brand);
        if ($brand === '') {
            throw new InvalidArgumentException('Merk mag niet leeg zijn.');
        }
        $this->brand = $brand;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function setModel(string $model): void
    {
        $model = trim($model);
        if ($model === '') {
            throw new InvalidArgumentException('Model mag niet leeg zijn.');
        }
        $this->model = $model;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    // Bouwjaar mag leeg blijven (null). Anders tussen 1900 en volgend jaar.
    public function setYear(?int $year): void
    {
        $maxYear = (int) date('Y') + 1;
        if ($year !== null && ($year < self::MIN_YEAR || $year > $maxYear)) {
            throw new InvalidArgumentException('Bouwjaar moet tussen ' . self::MIN_YEAR . ' en ' . $maxYear . ' liggen.');
        }
        $this->year = $year;
    }

    public function getFuelType(): string
    {
        return $this->fuelType;
    }

    public function setFuelType(string $fuelType): void
    {
        if (!in_array($fuelType, self::FUEL_TYPES, true)) {
            throw new InvalidArgumentException('Onbekende brandstof: ' . $fuelType);
        }
        $this->fuelType = $fuelType;
    }

    public function getVehicleType(): string
    {
        return $this->vehicleType;
    }

    public function setVehicleType(string $vehicleType): void
    {
        if (!in_array($vehicleType, self::VEHICLE_TYPES, true)) {
            throw new InvalidArgumentException('Onbekend type voertuig: ' . $vehicleType);
        }
        $this->vehicleType = $vehicleType;
    }

    // Nieuw (nog geen id) → INSERT. Bestaat al → UPDATE.
    public function save(): void
    {
        if ($this->customerId === null || $this->licencePlate === '' || $this->brand === '' || $this->model === '') {
            throw new LogicException('Een voertuig heeft een klant, nummerplaat, merk en model nodig.');
        }

        $connection = Db::getConnection();

        if ($this->id === null) {
            $statement = $connection->prepare(
                'INSERT INTO vehicle (fk_customer_id, licence_plate, brand, model, year, fuel_type, vehicle_type)
                VALUES (:customer, :plate, :brand, :model, :year, :fuel, :type)'
            );
        } else {
            $statement = $connection->prepare(
                'UPDATE vehicle
                SET fk_customer_id = :customer, licence_plate = :plate, brand = :brand, model = :model,
                    year = :year, fuel_type = :fuel, vehicle_type = :type
                WHERE id = :id'
            );
            $statement->bindValue(':id', $this->id);
        }

        $statement->bindValue(':customer', $this->customerId);
        $statement->bindValue(':plate', $this->licencePlate);
        $statement->bindValue(':brand', $this->brand);
        $statement->bindValue(':model', $this->model);
        $statement->bindValue(':year', $this->year);
        $statement->bindValue(':fuel', $this->fuelType);
        $statement->bindValue(':type', $this->vehicleType);
        $statement->execute();

        if ($this->id === null) {
            $this->id = (int) $connection->lastInsertId();
        } elseif ($statement->rowCount() === 0) {
            // 0 rijen aangepast: bestaat dit id wel? (of was er gewoon niets veranderd?)
            $check = $connection->prepare('SELECT 1 FROM vehicle WHERE id = :id');
            $check->execute([':id' => $this->id]);
            if ($check->fetchColumn() === false) {
                throw new OutOfRangeException('Voertuig niet gevonden.');
            }
        }
    }

    /**
     * Alle voertuigen van één klant, als een lijst (array) van Vehicle-objecten.
     *
     * @return self[]
     */
    public static function findByCustomer(int $customerId): array
    {
        $statement = Db::getConnection()->prepare(
            'SELECT id, fk_customer_id, licence_plate, brand, model, year, fuel_type, vehicle_type
            FROM vehicle
            WHERE fk_customer_id = :customer
            ORDER BY id'
        );
        $statement->bindValue(':customer', $customerId);
        $statement->execute();

        $vehicles = [];
        while ($row = $statement->fetch()) {
            // Rechtstreeks invullen i.p.v. via de setters: een setter weigert lege velden, en een
            // onvolledig voertuig dat al in de database staat, mag de pagina niet laten crashen.
            $vehicle = new self();
            $vehicle->id = (int) $row['id'];
            $vehicle->customerId = (int) $row['fk_customer_id'];
            $vehicle->licencePlate = (string) $row['licence_plate'];
            $vehicle->brand = (string) $row['brand'];
            $vehicle->model = (string) $row['model'];
            $vehicle->year = $row['year'] === null ? null : (int) $row['year'];
            $vehicle->fuelType = $row['fuel_type'] ?? 'none';
            $vehicle->vehicleType = $row['vehicle_type'] ?? 'none';
            $vehicles[] = $vehicle;
        }

        return $vehicles;
    }
}
