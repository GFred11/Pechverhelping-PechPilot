<?php
declare(strict_types=1);

// Eén gebruiker uit de tabel `users`: een admin, een klant (customer) of een dépanneur (employee).
//
// Gebruik bij het inloggen:
//   $user = User::findByEmail($email);           // zoekt in de database, geeft een User of null
//   if ($user !== null && $user->canLogin($password)) { ... }
//
// Alle SQL voor gebruikers staat in deze klasse, nooit in een pagina.
class User
{
    private const VALID_ROLES = ['admin', 'customer', 'employee', 'user'];

    // private: enkel deze klasse kan de waarden rechtstreeks aanpassen (encapsulatie).
    // Andere code gebruikt de getters en setters hieronder.
    private ?int $id = null;
    private string $email = '';
    private ?string $passwordHash = null;
    private string $role = 'user';
    private ?string $firstName = null;
    private ?string $lastName = null;
    private ?string $phone = null;
    private bool $active = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $email = strtolower(trim($email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Vul een geldig e-mailadres in.');
        }
        $this->email = $email;
    }

    public function getPasswordHash(): ?string
    {
        return $this->passwordHash;
    }

    // Krijgt de HASH uit de database, nooit het gewone wachtwoord.
    public function setPasswordHash(?string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        if (!in_array($role, self::VALID_ROLES, true)) {
            throw new InvalidArgumentException('Onbekende rol: ' . $role);
        }
        $this->role = $role;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): void
    {
        if ($firstName !== null && trim($firstName) === '') {
            throw new InvalidArgumentException('Voornaam mag niet leeg zijn.');
        }
        $this->firstName = $firstName === null ? null : trim($firstName);
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): void
    {
        if ($lastName !== null && trim($lastName) === '') {
            throw new InvalidArgumentException('Achternaam mag niet leeg zijn.');
        }
        $this->lastName = $lastName === null ? null : trim($lastName);
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    // Een Belgisch nummer zoals 0470 12 34 56 of +32 470 12 34 56.
    // Spaties, punten, streepjes en / mogen; we bewaren enkel de cijfers (en een + vooraan).
    public function setPhone(?string $phone): void
    {
        if ($phone === null) {
            $this->phone = null;
            return;
        }
        $clean = (string) preg_replace('/[\s.\/-]/', '', $phone);
        if (preg_match('/^(\+32|0)[1-9][0-9]{7,8}$/', $clean) !== 1) {
            throw new InvalidArgumentException('Vul een geldig Belgisch telefoonnummer in, bv. 0470 12 34 56.');
        }
        $this->phone = $clean;
    }

    // Maakt van een gewoon wachtwoord een hash. Het gewone wachtwoord wordt nergens bewaard.
    public function setPassword(string $password): void
    {
        if (mb_strlen($password) < 8) {
            throw new InvalidArgumentException('Het wachtwoord moet minstens 8 tekens hebben.');
        }
        $this->passwordHash = password_hash($password, PASSWORD_DEFAULT);
    }

    // Kolom `is_active`: een klant moet eerst door de admin geactiveerd worden.
    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    // Klopt het ingetypte wachtwoord met de hash uit de database?
    // password_verify() rekent dat uit; het echte wachtwoord staat nergens opgeslagen.
    public function canLogin(string $password): bool
    {
        if ($this->passwordHash === null || $this->passwordHash === '') {
            return false;
        }
        return password_verify($password, $this->passwordHash);
    }

    // Op welke startpagina komt deze gebruiker na het inloggen? null = rol zonder eigen pagina.
    public function getStartPage(): ?string
    {
        return self::startPageForRole($this->role);
    }

    private static function startPageForRole(string $role): ?string
    {
        return match ($role) {
            'admin' => 'admin/',
            'customer' => 'index.php',
            'employee' => 'pechverhelper/oproepen.php',
            default => null,
        };
    }

    // Is de ingelogde gebruiker (uit de sessie) een van deze rollen?
    // Voorbeeld: User::hasRole('admin') of User::hasRole('admin', 'employee')
    public static function hasRole(string ...$roles): bool
    {
        return isset($_SESSION['user_id'], $_SESSION['role'])
            && in_array($_SESSION['role'], $roles, true);
    }

    // Zet dit bovenaan elke beschermde pagina, bv. User::requireRole('admin');
    // - niet ingelogd → naar login.php
    // - ingelogd met een andere rol → naar je eigen startpagina
    // De paden beginnen met ../ omdat de pagina's in een map staan (admin/, klant/, pechverhelper/).
    // In ajax/ gebruik je hasRole() en geef je een JSON-fout terug, geen doorverwijzing.
    public static function requireRole(string ...$roles): void
    {
        // Beschermde pagina's niet bewaren in de browser: zo toont de terugknop ze niet meer na het uitloggen.
        header('Cache-Control: no-store');

        if (self::hasRole(...$roles)) {
            return;
        }

        $startPage = isset($_SESSION['user_id'], $_SESSION['role'])
            ? self::startPageForRole((string) $_SESSION['role'])
            : null;

        header('Location: ../' . ($startPage ?? 'login.php'));
        exit;
    }

    // Nieuw (nog geen id) → INSERT. Bestaat al → UPDATE.
    public function save(): void
    {
        if ($this->email === '' || $this->passwordHash === null) {
            throw new LogicException('Een gebruiker heeft minstens een e-mailadres en een wachtwoord nodig.');
        }

        $connection = Db::getConnection();

        if ($this->id === null) {
            $statement = $connection->prepare(
                'INSERT INTO users (email, password_hash, role, first_name, last_name, phone, is_active, created_at)
                VALUES (:email, :hash, :role, :first, :last, :phone, :active, NOW())'
            );
        } else {
            $statement = $connection->prepare(
                'UPDATE users
                SET email = :email, password_hash = :hash, role = :role, first_name = :first,
                    last_name = :last, phone = :phone, is_active = :active
                WHERE id = :id'
            );
            $statement->bindValue(':id', $this->id);
        }

        $statement->bindValue(':email', $this->email);
        $statement->bindValue(':hash', $this->passwordHash);
        $statement->bindValue(':role', $this->role);
        $statement->bindValue(':first', $this->firstName);
        $statement->bindValue(':last', $this->lastName);
        $statement->bindValue(':phone', $this->phone);
        $statement->bindValue(':active', (int) $this->active);
        $statement->execute();

        if ($this->id === null) {
            $this->id = (int) $connection->lastInsertId();
        }
    }

    // Bestaat er al een account met dit e-mailadres?
    public static function emailExists(string $email): bool
    {
        return self::findByEmail($email) !== null;
    }

    // Zet een niet-actieve gebruiker op actief (issue #19). Geeft false als hij al actief was.
    // "WHERE ... is_active = 0" maakt dit veilig bij een dubbelklik: komen er twee verzoeken tegelijk,
    // dan wacht het tweede tot het eerste klaar is en past het daarna 0 rijen aan.
    public static function activateById(int $id): bool
    {
        $statement = Db::getConnection()->prepare(
            'UPDATE users SET is_active = 1 WHERE id = :id AND (is_active = 0 OR is_active IS NULL)'
        );
        $statement->bindValue(':id', $id);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    // Een gebruiker opzoeken met zijn id, of null.
    public static function findById(int $id): ?self
    {
        $statement = Db::getConnection()->prepare('SELECT email FROM users WHERE id = :id');
        $statement->bindValue(':id', $id);
        $statement->execute();
        $email = $statement->fetchColumn();

        return $email === false ? null : self::findByEmail((string) $email);
    }

    // static: je roept dit op met User::findByEmail(), zonder eerst een object te hebben.
    // Logisch, want bij het inloggen weet je nog niet wie de gebruiker is.
    // Geeft een User-object terug, of null als het e-mailadres niet bestaat.
    public static function findByEmail(string $email): ?self
    {
        $statement = Db::getConnection()->prepare(
            'SELECT id, email, password_hash, role, first_name, last_name, phone, is_active
            FROM users
            WHERE email = :email
            LIMIT 1'
        );
        $statement->bindValue(':email', strtolower(trim($email)));
        $statement->execute();

        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        $user = new self();
        $user->setId((int) $row['id']);
        $user->setEmail($row['email']);
        $user->setPasswordHash($row['password_hash']);
        $user->setRole($row['role'] ?? 'user');
        // Naam en telefoon rechtstreeks invullen: de setters weigeren lege namen en oude nummers,
        // en een onvolledig account in de database mag het inloggen niet laten crashen.
        $user->firstName = $row['first_name'];
        $user->lastName = $row['last_name'];
        $user->phone = $row['phone'];
        $user->setActive((int) $row['is_active'] === 1);

        return $user;
    }
}
