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
        $this->firstName = $firstName;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): void
    {
        $this->lastName = $lastName;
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
            'employee' => 'pechverhelper/',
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

    // static: je roept dit op met User::findByEmail(), zonder eerst een object te hebben.
    // Logisch, want bij het inloggen weet je nog niet wie de gebruiker is.
    // Geeft een User-object terug, of null als het e-mailadres niet bestaat.
    public static function findByEmail(string $email): ?self
    {
        $statement = Db::getConnection()->prepare(
            'SELECT id, email, password_hash, role, first_name, last_name, is_active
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
        $user->setFirstName($row['first_name']);
        $user->setLastName($row['last_name']);
        $user->setActive((int) $row['is_active'] === 1);

        return $user;
    }
}
