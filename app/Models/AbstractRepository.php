<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOStatement;

/** Partage la connexion PDO et l'exécution des requêtes entre les dépôts. */
abstract class AbstractRepository
{
    public function __construct(protected readonly PDO $pdo)
    {
    }

    /**
     * Exécute une requête simple ou une requête préparée lorsqu'elle contient des paramètres.
     *
     * @param array<string, int|string|null> $parameters
     */
    protected function run(string $sql, array $parameters = []): PDOStatement
    {
        if ($parameters === []) {
            $statement = $this->pdo->query($sql);

            if ($statement === false) {
                throw new \RuntimeException('La requête SQL n’a retourné aucun résultat.');
            }

            return $statement;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement;
    }
}
