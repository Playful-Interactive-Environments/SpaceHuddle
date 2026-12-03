<?php

namespace App\Factory;

use Cake\Database\Connection;
use Cake\Database\Query\DeleteQuery;
use Cake\Database\Query\InsertQuery;
use Cake\Database\Query\SelectQuery;
use Cake\Database\Query\UpdateQuery;

/**
 * Factory.
 */
final class QueryFactory
{
    private Connection $connection;

    /**
     * The constructor.
     *
     * @param Connection $connection The database connection
     */
    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Create a new 'select' query for the given table.
     *
     * @param string $table The table name
     *
     * @throws \RuntimeException
     *
     * @return SelectQuery<mixed> A new select query
     */
    public function newSelect(string $table): SelectQuery
    {
        return $this->connection->selectQuery([], $table);
    }

    /**
     * Create a new query.
     *
     * @return SelectQuery<mixed> The query
     */
    public function newQuery(): SelectQuery
    {
        return $this->connection->selectQuery();
    }

    /**
     * Create an 'update' statement for the given table.
     *
     * @param string $table The table to update rows from
     * @param array<mixed> $data The values to be updated
     *
     * @return UpdateQuery The new update query
     */
    public function newUpdate(string $table, array $data): UpdateQuery
    {
        return $this->connection->updateQuery($table)->set($data);
    }

    /**
     * Create an 'insert' statement for the given table.
     *
     * @param string $table The table to insert rows from
     * @param array<mixed> $data The values to be updated
     *
     * @return InsertQuery The new insert query
     */
    public function newInsert(string $table, array $data): InsertQuery
    {
        return $this->connection->insertQuery()->insert(array_keys($data))
            ->into($table)
            ->values($data);
    }

    /**
     * Create a 'delete' query for the given table.
     *
     * @param string $table The table to delete from
     *
     * @return DeleteQuery A new delete query
     */
    public function newDelete(string $table): DeleteQuery
    {
        return $this->connection->deleteQuery($table);
    }

    /**
     * Clone the given query entry.
     *
     * @param string $table The table to insert rows from
     * @param array $conditions The WHERE conditions to add with AND.
     * @param string|array<string>|null $parentIdColumn Name of the parent column if there is a new parent key value
     * @param string|array<string>|null $newParentId New parent key value to be inserted
     * @param array<string> $columns Columns to be cloned
     * @param bool $createUuid Table has unique id column
     *
     * @return string|null newId
     */
    public function newClone(
        string $table,
        array $conditions = [],
        array $columns = [],
        string|array|null $parentIdColumn = null,
        string|array|null $newParentId = null,
        bool $createUuid = true,
    ): ?string {
        $specialColumns = [];
        $specialColumnsValues = [];
        if ($parentIdColumn) {
            if (is_array($parentIdColumn)) {
                for ($i = 0; $i < count($parentIdColumn); $i++) {
                    array_push($specialColumns, $parentIdColumn[$i]);
                    if ($newParentId[$i]) {
                        array_push($specialColumnsValues, "'$newParentId[$i]' as $parentIdColumn[$i]");
                    } else {
                        array_push($specialColumnsValues, $parentIdColumn[$i]);
                    }
                }
            } else {
                array_push($specialColumns, $parentIdColumn);
                if ($newParentId) {
                    array_push($specialColumnsValues, "'$newParentId' as $parentIdColumn");
                } else {
                    array_push($specialColumnsValues, $parentIdColumn);
                }
            }
        }
        $nullColumns = array_keys(array_filter($conditions, function ($value) {
            return $value === null;
        }));
        $conditions = array_filter($conditions, function ($value) {
            return $value !== null;
        });
        $id = null;
        if ($createUuid) {
            $rowCount = $this->connection->selectQuery([], $table)
                ->select([1])
                ->where($conditions)
                ->whereNull($nullColumns)
                ->execute()
                ->rowCount();

            if ($rowCount > 1) {
                array_push($specialColumns, "id");
                array_push($specialColumnsValues, "UUID() AS id");
            } else {
                $id = uuid_create();
                array_push($specialColumns, "id");
                array_push($specialColumnsValues, "'$id' AS id");
            }
        }

        $select = $this->connection->selectQuery([], $table)
            ->select(array_merge($specialColumnsValues, $columns))
            ->where($conditions)
            ->whereNull($nullColumns);
        $itemCount = $this->connection->insertQuery()->insert(array_merge($specialColumns, $columns))
            ->into($table)
            ->values($select)
            ->execute()
            ->rowCount();

        if ($itemCount == 1 && $createUuid) {
            return $id;
        }

        return null;
    }
}
