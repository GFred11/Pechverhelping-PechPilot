<?php
declare(strict_types=1);

// Een klant uit de tabel `customer`. De login (e-mail, wachtwoord, naam) staat in `users`;
// hier staan het klantnummer en het adres. `userId` koppelt de klant aan zijn user.
//
// Voorbeeld:
//   $customer = new Customer();
//   $customer->setUserId(2);
//   $customer->setStreet('Kerkstraat');   // gooit een Exception als de straat leeg is
//   $customer->setHouseNo('10');
//   $customer->setCity('Antwerpen');
//   $customer->setPostalCode('2000');
//   $customer->save();                    // alle adresvelden zijn verplicht
class Customer
{
    private ?int $id = null;
    private ?int $userId = null;
    private ?string $customerNo = null;
    private string $street = '';
    private string $houseNo = '';
    private string $city = '';
    private string $postalCode = '';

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

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        if ($userId < 1) {
            throw new InvalidArgumentException('Een klant moet aan een gebruiker gekoppeld zijn.');
        }
        $this->userId = $userId;
    }

    public function getCustomerNo(): ?string
    {
        return $this->customerNo;
    }

    // Bv. PP-0001. Mag leeg blijven (null) zolang de admin er nog geen gaf.
    public function setCustomerNo(?string $customerNo): void
    {
        $customerNo = $customerNo === null ? null : strtoupper(trim($customerNo));
        $this->customerNo = $customerNo === '' ? null : $customerNo;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function setStreet(string $street): void
    {
        $street = trim($street);
        if ($street === '') {
            throw new InvalidArgumentException('Straat mag niet leeg zijn.');
        }
        $this->street = $street;
    }

    public function getHouseNo(): string
    {
        return $this->houseNo;
    }

    // Een huisnummer kan ook letters hebben, bv. 12B of 3 bus 2.
    public function setHouseNo(string $houseNo): void
    {
        $houseNo = trim($houseNo);
        if ($houseNo === '') {
            throw new InvalidArgumentException('Huisnummer mag niet leeg zijn.');
        }
        $this->houseNo = $houseNo;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): void
    {
        $city = trim($city);
        if ($city === '') {
            throw new InvalidArgumentException('Gemeente mag niet leeg zijn.');
        }
        $this->city = $city;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    // Een Belgische postcode bestaat uit 4 cijfers, van 1000 tot 9999.
    public function setPostalCode(string $postalCode): void
    {
        $postalCode = trim($postalCode);
        if (preg_match('/^[1-9][0-9]{3}$/', $postalCode) !== 1) {
            throw new InvalidArgumentException('Postcode moet uit 4 cijfers bestaan, bv. 2800.');
        }
        $this->postalCode = $postalCode;
    }

    // Nieuw (nog geen id) → INSERT. Bestaat al → UPDATE.
    public function save(): void
    {
        if ($this->userId === null) {
            throw new LogicException('Koppel de klant eerst aan een gebruiker met setUserId().');
        }
        if ($this->street === '' || $this->houseNo === '' || $this->city === '' || $this->postalCode === '') {
            throw new LogicException('Vul het volledige adres in: straat, huisnummer, gemeente en postcode.');
        }

        $connection = Db::getConnection();

        if ($this->id === null) {
            $statement = $connection->prepare(
                'INSERT INTO customer (fk_user_id, customer_no, street, house_no, city, postal_code)
                VALUES (:user, :customer_no, :street, :house_no, :city, :postal_code)'
            );
        } else {
            $statement = $connection->prepare(
                'UPDATE customer
                SET fk_user_id = :user, customer_no = :customer_no, street = :street,
                    house_no = :house_no, city = :city, postal_code = :postal_code
                WHERE id = :id'
            );
            $statement->bindValue(':id', $this->id);
        }

        $statement->bindValue(':user', $this->userId);
        $statement->bindValue(':customer_no', $this->customerNo);
        $statement->bindValue(':street', $this->street);
        $statement->bindValue(':house_no', $this->houseNo);
        $statement->bindValue(':city', $this->city);
        $statement->bindValue(':postal_code', $this->postalCode);
        $statement->execute();

        if ($this->id === null) {
            $this->id = (int) $connection->lastInsertId();
        } elseif ($statement->rowCount() === 0) {
            // 0 rijen aangepast: bestaat dit id wel? (of was er gewoon niets veranderd?)
            $check = $connection->prepare('SELECT 1 FROM customer WHERE id = :id');
            $check->execute([':id' => $this->id]);
            if ($check->fetchColumn() === false) {
                throw new OutOfRangeException('Klant niet gevonden.');
            }
        }
    }

    // Het volgende vrije klantnummer: PP-0001, PP-0002, ...
    public static function nextCustomerNo(): string
    {
        $statement = Db::getConnection()->query(
            "SELECT MAX(CAST(SUBSTRING(customer_no, 4) AS UNSIGNED)) FROM customer WHERE customer_no LIKE 'PP-%'"
        );
        $highest = (int) $statement->fetchColumn();
        return sprintf('PP-%04d', $highest + 1);
    }

    // Een nieuwe klant invoeren (issue #18): login + klantgegevens + eerste voertuig.
    // Alles in één transactie: lukt één stap niet, dan wordt NIETS opgeslagen.
    // De klant krijgt rol 'customer' en is nog niet actief (de admin activeert hem later, #19).
    public static function register(User $user, self $customer, Vehicle $vehicle): void
    {
        $connection = Db::getConnection();
        $connection->beginTransaction();

        try {
            $user->setRole('customer');
            $user->setActive(false);
            $user->save();

            $customer->setUserId((int) $user->getId());
            $customer->setCustomerNo(self::nextCustomerNo());
            $customer->save();

            $vehicle->setCustomerId((int) $customer->getId());
            $vehicle->save();

            $connection->commit();
        } catch (Throwable $e) {
            $connection->rollBack();
            // De objecten krijgen hun id niet terug als het mislukte.
            $user->setId(null);
            $customer->setId(null);
            $vehicle->setId(null);
            throw $e;
        }
    }

    // Een klant activeren (issue #19): de login wordt actief, de klant krijgt een jaarabonnement
    // en een factuur van €200 + 21% btw = €242 (per voertuig). Alles in één transactie.
    // $paymentReceived: de admin vinkte "Betaling ontvangen" aan (nu altijd zo; zonder betaling
    // komt er later misschien een open factuur).
    // Geeft het abonnement en de factuur terug: ['subscription' => ..., 'invoice' => ...]
    public static function activate(int $customerId, bool $paymentReceived): array
    {
        $customer = self::findById($customerId);
        if ($customer === null || $customer->getUserId() === null) {
            throw new OutOfRangeException('Klant niet gevonden.');
        }
        $user = User::findById($customer->getUserId());
        if ($user === null || $user->getRole() !== 'customer') {
            throw new OutOfRangeException('Klant niet gevonden.');
        }

        $vehicles = Vehicle::findByCustomer($customerId);
        if ($vehicles === []) {
            throw new DomainException('Deze klant heeft nog geen voertuig.');
        }

        $connection = Db::getConnection();
        $connection->beginTransaction();

        try {
            // Eerst de klant actief zetten: lukt dat niet, dan was hij al actief (of klikte iemand dubbel).
            if (!User::activateById((int) $user->getId())) {
                throw new DomainException('Deze klant is al actief.');
            }

            $subscription = Subscription::startForCustomer($customerId, $vehicles, $paymentReceived);

            $invoice = Invoice::createForSubscription(
                $customerId,
                (int) $subscription->getId(),
                'Jaarabonnement pechverhelping',
                count($vehicles),
                Subscription::PRICE_EXCL_VAT,
                Subscription::VAT_RATE,
                $paymentReceived
            );

            $connection->commit();
        } catch (Throwable $e) {
            $connection->rollBack();
            throw $e;
        }

        return ['subscription' => $subscription, 'invoice' => $invoice];
    }

    // Alle klanten voor de klantenlijst van de admin, met naam, e-mail, aantal voertuigen en status.
    // Geeft gewone rijen (arrays) terug: deze lijst is enkel om te tonen.
    public static function findAllForAdmin(): array
    {
        $statement = Db::getConnection()->prepare(
            'SELECT c.id, c.customer_no, c.city, u.first_name, u.last_name, u.email, u.phone, u.is_active,
                (SELECT COUNT(*) FROM vehicle v WHERE v.fk_customer_id = c.id) AS vehicles,
                (SELECT CONCAT(v.brand, \' \', v.model, \' · \', v.licence_plate) FROM vehicle v
                    WHERE v.fk_customer_id = c.id ORDER BY v.id LIMIT 1) AS first_vehicle,
                (SELECT MAX(s.end_date) FROM subscription s
                    WHERE s.fk_customer_id = c.id AND s.status = :active) AS subscription_end
            FROM customer c
            INNER JOIN users u ON u.id = c.fk_user_id
            WHERE u.role = :role
            ORDER BY u.is_active ASC, c.id DESC'
        );
        $statement->execute([':active' => 'active', ':role' => 'customer']);

        return $statement->fetchAll();
    }

    // Een klant opzoeken met zijn eigen id (customer.id), of null.
    public static function findById(int $id): ?self
    {
        $statement = Db::getConnection()->prepare('SELECT fk_user_id FROM customer WHERE id = :id');
        $statement->bindValue(':id', $id);
        $statement->execute();
        $userId = $statement->fetchColumn();

        return $userId === false || $userId === null ? null : self::findByUserId((int) $userId);
    }

    // De klant die bij een login (users.id) hoort, of null als die er niet is.
    public static function findByUserId(int $userId): ?self
    {
        $statement = Db::getConnection()->prepare(
            'SELECT id, fk_user_id, customer_no, street, house_no, city, postal_code
            FROM customer
            WHERE fk_user_id = :user
            ORDER BY id
            LIMIT 1'
        );
        $statement->bindValue(':user', $userId);
        $statement->execute();

        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        // Rechtstreeks invullen i.p.v. via de setters: een setter weigert lege velden, en een
        // onvolledig adres dat al in de database staat, mag de pagina niet laten crashen.
        // (Een klant zonder fk_user_id kan daarna niet opgeslagen worden: save() vraagt een user.)
        $customer = new self();
        $customer->id = (int) $row['id'];
        $customer->userId = $row['fk_user_id'] === null ? null : (int) $row['fk_user_id'];
        $customer->customerNo = $row['customer_no'];
        $customer->street = (string) $row['street'];
        $customer->houseNo = (string) $row['house_no'];
        $customer->city = (string) $row['city'];
        $customer->postalCode = (string) $row['postal_code'];

        return $customer;
    }
}
