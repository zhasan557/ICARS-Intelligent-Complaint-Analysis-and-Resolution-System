<?php
declare(strict_types=1);

namespace Icars\AI;

/**
 * The closed vocabulary the AI must choose from (categories, departments, levels), supplied by the application.
 * Keeps the AI layer independent of the database: entries are ['id' => int, 'name' => string, 'description' => ?string].
 */
final class AIContext
{
    public function __construct(private array $categories, private array $departments, private array $levels)
    {
    }

    public function categories(): array  { return $this->categories; }
    public function departments(): array { return $this->departments; }
    public function levels(): array      { return $this->levels; }

    public function findCategory(string $name): ?array   { return self::find($this->categories, $name); }
    public function findDepartment(string $name): ?array { return self::find($this->departments, $name); }
    public function findLevel(string $name): ?array      { return self::find($this->levels, $name); }

    public static function norm(string $s): string
    {
        return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $s)));
    }

    private static function find(array $list, string $name): ?array
    {
        $n = self::norm($name);
        foreach ($list as $entry) {
            if (self::norm((string)$entry['name']) === $n) {
                return $entry;
            }
        }
        return null;
    }

    /** @throws AIException when the vocabulary needed for classification is missing */
    public function assertUsable(): void
    {
        if (!$this->categories || !$this->departments || !$this->levels) {
            throw new AIException(AIException::CONFIG, 'Categories, departments and priority levels must exist before the AI can classify complaints.');
        }
    }
}
