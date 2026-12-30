<?php

declare(strict_types=1);
/**
 * This file is part of Hyperf.
 *
 * @link     https://www.hyperf.io
 * @document https://hyperf.wiki
 * @contact  group@hyperf.io
 * @license  https://github.com/hyperf/hyperf/blob/master/LICENSE
 */

namespace Business\Hyperf\Service\Traits;

use Business\Hyperf\Constants\Constant;
use Business\Hyperf\Model\BaseModel;
use Closure;
use Hyperf\Collection\Arr;
use Hyperf\Coroutine\Coroutine;
use Hyperf\Database\ConnectionInterface;
use Hyperf\Database\Model\Builder as ModelBuilder;
use Hyperf\Database\Model\Relations\Relation;
use Hyperf\Database\Query\Builder;
use Hyperf\DbConnection\Db as DB;
use Hyperf\DbConnection\Model\Model;
use Throwable;

use function Business\Hyperf\Utils\Collection\data_get;
use function Hyperf\Collection\data_set;
use function Hyperf\Config\config;
use function Hyperf\Coroutine\go;
use function Hyperf\Support\call;

trait BaseDb
{
    /**
     * 获取模型别名.
     * @return string
     */
    public static function getModelAlias()
    {
        return static::getCustomClassName();
    }

    /**
     * 获取 make.
     * @param null|string $make
     * @return string
     */
    public static function getMake($make = null)
    {
        return $make === null ? static::getModelAlias() : $make;
    }

    /**
     * 创建model.
     * @param null|string $connection 数据库连接 默认：default
     * @param null|string $make 模型别名
     * @param null|array $parameters 参数
     * @param null|string $table 表名 默认使用model配置的表名
     * @param null|Relation $relation 关联对象
     * @param null|array $dbConfig 数据库配置
     * @return null|BaseModel|Relation|string
     */
    public static function createModel(?string $connection = Constant::DB_CONNECTION_DEFAULT, ?string $make = null, ?array $parameters = [], ?string $table = null, ?Relation &$relation = null, ?array $dbConfig = [])
    {
        return BaseModel::createModel($connection, $make, $parameters, $table, $relation, $dbConfig);
    }

    /**
     * 获取模型 model.
     * @param null|array|string $connection 数据库连接 默认：default
     * @param null|array|string $table 表名 默认使用model配置的表名
     * @param null|array $parameters model初始化参数
     * @param null|string $make model别名 默认:null
     * @param null|Relation $relation 关联对象
     * @param null|array $dbConfig 数据库配置
     * @return null|BaseModel|Relation|string
     */
    public static function getModel(array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null, ?array $parameters = [], ?string $make = null, ?Relation &$relation = null, ?array $dbConfig = [])
    {
        $baseConfig = static::handleDbConfig($connection, $table);
        $connection = data_get($baseConfig, Constant::CONNECTION);
        $table = data_get($baseConfig, Constant::DB_EXECUTION_PLAN_TABLE);

        $dbConfig = [
            'database' => $connection,
        ];

        return static::createModel($connection, static::getMake($make), $parameters, $table, $relation, $dbConfig);
    }

    /**
     * 添加.
     * @param array $data 数据
     * @param null|bool $isGetId 是否返回 id true:是 false:否
     * @param null|array|string $connection 数据库连接 默认：default
     * @param null|array|string $table 表名 默认使用model配置的表名
     * @return bool|int
     * @throws Throwable
     */
    public static function insert(array $data, bool $isGetId = false, array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null)
    {
        if (empty($data)) {
            return false;
        }

        //        $retry = 0;
        //        beginning:
        //        try {
        if ($isGetId) {
            return static::getModel($connection, $table)->insertGetId($data);
        }

        return static::getModel($connection, $table)->insert($data);
        //        } catch (\Throwable $throwable) {
        //
        //            if ($retry < 10) {
        //                $retry = $retry + 1;
        //                Coroutine::sleep(rand(2, 5));
        //                goto beginning;
        //            }
        //
        //            throw $throwable;
        //        }
    }

    /**
     * 添加.
     * @param array $columns 数据
     * @param Builder|Closure|ModelBuilder|string $query
     * @param array|string $connection 数据库连接 默认：default
     * @param null|array|string $table 表名 默认使用model配置的表名
     * @return bool
     * @throws Throwable
     */
    public static function insertUsing(array $columns, Builder|Closure|ModelBuilder|string $query, array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null): bool
    {
        if (empty($columns)) {
            return false;
        }

        return static::getModel($connection, $table)->insertUsing($columns, $query);
    }

    /**
     * Insert new records into the table using a subquery while ignoring errors.
     */
    public static function insertOrIgnoreUsing(array $columns, array|Builder|Closure|ModelBuilder|string $query, array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null): int
    {
        return static::getModel($connection, $table)->insertOrIgnoreUsing($columns, $query);
    }

    /**
     * Insert ignore a new record into the database.
     */
    public static function insertOrIgnore(array $values, array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null): int
    {
        return static::getModel($connection, $table)->insertOrIgnore($values);
    }

    /**
     * 更新.
     * @param array $where 更新的条件
     * @param array $data 更新的数据
     * @param array $handleData 执行更新时要附加的操作
     * @param array|string $connection 数据库连接 默认：default
     * @param null|array|string $table 表名 默认使用model配置的表名
     * @throws Throwable
     */
    public static function update(array $where, array $data, array $handleData = [], array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null): bool|int
    {
        if (empty($where) || empty($data)) {
            return false;
        }

        //        $retry = 0;
        //        beginning:
        //        try {
        $model = static::getModel($connection, $table);

        $model = $model->buildWhere($where);
        if (is_array($handleData) && ! empty($handleData)) {
            foreach ($handleData as $callback) {
                $model = call($callback, [$model]);
            }
        }

        return $model->update($data);
        //        } catch (\Throwable $throwable) {
        //
        //            if ($retry < 10) {
        //                $retry = $retry + 1;
        //                Coroutine::sleep(rand(2, 5));
        //                goto beginning;
        //            }
        //
        //            throw $throwable;
        //        }
    }

    /**
     * Insert or update a record matching the attributes, and fill it with values.
     * @param array $attributes where条件
     * @param array $values 添加的数据
     * @param array|string $connection
     * @param array|string|null $table
     * @return bool
     */
    public static function updateOrInsert(array $attributes, array $values = [], array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null): bool
    {
        return static::getModel($connection, $table)->updateOrInsert($attributes, $values);
    }

    /**
     * Insert new records or update the existing ones.
     *
     * @param array $values
     * @param array|string $uniqueBy
     * @param null|array $update
     * @param array|string $connection
     * @param array|string|null $table
     * @return int
     */
    public static function upsert(array $values, array|string $uniqueBy, null|array $update = null, array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null): int
    {
        return static::getModel($connection, $table)->upsert($values, $uniqueBy, $update);
    }

    /**
     * 删除.
     * @param array $where 删除条件
     * @param null|array $handleData 执行数据库操作前必须通过的校验
     * @param null|array|string $connection 数据库连接 默认：default
     * @param null|array|string $table 表名 默认使用model配置的表名
     * @throws Throwable
     */
    public static function delete(array $where, array $handleData = [], array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null): bool|int
    {
        if (empty($where)) {
            return false;
        }

        //        $retry = 0;
        //        beginning:
        //        try {
        $model = static::getModel($connection, $table);
        $model = $model->buildWhere($where);
        if (is_array($handleData) && ! empty($handleData)) {
            foreach ($handleData as $callback) {
                $model = call($callback, [$model]);
            }
        }

        return $model->delete(); // 逻辑删除
        //        } catch (\Throwable $throwable) {
        //
        //            if ($retry < 10) {
        //                $retry = $retry + 1;
        //                Coroutine::sleep(rand(2, 5));
        //                goto beginning;
        //            }
        //
        //            throw $throwable;
        //        }
    }

    /**
     * 更新或者新增记录.
     * @param array $where where条件
     * @param array $data 数据
     * @param null|array $handleData 执行数据库操作前必须通过的校验
     * @param null|array|string $connection 数据库连接 默认：default
     * @param null|array|string $table 表名 默认使用model配置的表名
     * @return array [
     *               'lock' => $lock,
     *               'dbOperation' => data_get($rs, 'dbOperation', 'no'),
     *               'data' => $rs,
     *               ];
     * @throws Throwable
     */
    public static function updateOrCreate(array $where, array $data, ?array $handleData = [], null|array|string $connection = Constant::DB_CONNECTION_DEFAULT, null|array|string $table = null)
    {
        //        $model = static::getModel($connection, $table);
        //        $key = serialize(Arr::collapse([
        //            [
        //                $model->getConnectionName(),
        //                $model->getTable(),
        //            ], $where,
        //        ]));
        //        $key = md5($key);
        //        unset($model);
        //
        //        //        $select = data_get($handleData, Constant::DB_OPERATION_SELECT, []);
        //        //        if (!empty($select)) {
        //        //            $select = array_unique(Arr::collapse([[$model->getKeyName()], $select]));
        //        //            $model = $model->select($select);
        //        //        }
        //
        //        $service = static::getNamespaceClass();
        //
        //        $parameters = [
        //            function () use ($where, $data, $handleData, $connection, $table) {
        //                //                $retry = 0;
        //                //                beginning:
        //
        //                $model = static::getModel($connection, $table);
        //
        //                $select = data_get($handleData, Constant::DB_OPERATION_SELECT, []);
        //                if (! empty($select)) {
        //                    $select = array_unique(Arr::collapse([[$model->getKeyName()], $select]));
        //                    $model = $model->select($select);
        //                }
        //                data_set($where, 'handleData', $handleData);
        //
        //                //                try {
        //                return $model->updateOrCreate($where, $data); // ->select($select) updateOrCreate：不可以添加主键id的值  updateOrInsert：可以添加主键id的值
        //                //                } catch (\Throwable $throwable) {
        //                //
        //                //                    if (false !== strpos($throwable->getMessage(), "wait_timeout")) {//如果不是主键冲突，就重试
        //                //                        if ($retry < 3) {
        //                //                            $retry = $retry + 1;
        //                //                            Coroutine::sleep(rand(2, 5));
        //                //                            goto beginning;
        //                //                        }
        //                //                    }
        //                //
        //                //                    throw $throwable;
        //                //                }
        //            },
        //        ];
        //        $rs = $lock = static::handleLock([$key], $parameters);
        //
        //        if ($rs === false) {// 如果获取分布式锁失败，就直接查询数据
        //            $serialHandle = data_get($handleData, Constant::SERIAL_HANDLE, []);
        //
        //            $forceRelease = data_get($serialHandle, 'forceRelease', true); // 是否强制释放锁 true：是  false：否
        //            $releaseTime = data_get($serialHandle, 'releaseTime', 1);
        //
        //            if ($forceRelease) {
        //                Coroutine::sleep($releaseTime);
        //                // 释放锁
        //                $serialHandle = Arr::collapse(
        //                    [
        //                        $serialHandle,
        //                        [
        //                            getJobData($service, 'forceReleaseLock', [$key, 'forceRelease', 0]), // 获取分布式锁失败时，强制释放锁
        //                        ],
        //                    ]
        //                );
        //            }
        //            //            else {
        //            //                $rs = $model->buildWhere($where)->first();
        //            //            }
        //
        //            foreach ($serialHandle as $handle) {
        //                $service = data_get($handle, Constant::SERVICE, '');
        //                $method = data_get($handle, Constant::METHOD, '');
        //                $parameters = data_get($handle, Constant::PARAMETERS, []);
        //
        //                if (empty($service) || empty($method) || ! method_exists($service, $method)) {
        //                    continue;
        //                }
        //
        //                $service::{$method}(...$parameters);
        //            }
        //
        //            return static::updateOrCreate(...func_get_args());
        //        }

//        $retry = 0;
//        beginning:

        $model = static::getModel($connection, $table);

        $select = data_get($handleData, Constant::DB_OPERATION_SELECT, []);
        if (! empty($select)) {
            $select = array_unique(Arr::collapse([[$model->getKeyName()], $select]));
            $model = $model->select($select);
        }
        data_set($where, 'handleData', $handleData);

//        try {
//            $rs = $lock = $model->updateOrCreate($where, $data); // ->select($select) updateOrCreate：不可以添加主键id的值  updateOrInsert：可以添加主键id的值
//        } catch (Throwable $throwable) {
//            if ($retry < 10) {
//                $retry = $retry + 1;
//                Coroutine::sleep(rand(2, 5));
//                goto beginning;
//            }
//
//            throw $throwable;
//        }

        $rs = $lock = $model->updateOrCreate($where, $data); // ->select($select) updateOrCreate：不可以添加主键id的值  updateOrInsert：可以添加主键id的值

        return [
            'lock' => $lock,
            Constant::DB_OPERATION => $lock === false ? Constant::DB_OPERATION_SELECT : data_get($rs, Constant::DB_OPERATION, Constant::DB_OPERATION_DEFAULT),
            Constant::DATA => $rs,
        ];
    }

    /**
     * 获取数据库配置.
     * @param null|array $parameters model初始化参数
     * @param null|string $make model别名 默认:null
     * @param null|string $table 表名 默认使用model配置的表名
     * @param string $connection 数据库连接 默认：default
     * @return mixed
     */
    public static function getDbConfig(?array $parameters = [], ?string $make = null, ?string $table = null, $connection = Constant::DB_CONNECTION_DEFAULT)
    {
        $model = static::getModel($connection, $table, $parameters, $make);
        $dbConfig = config(Constant::DATABASES . Constant::LINKER . $model->getConnectionName(), config(Constant::DATABASES . Constant::LINKER . Constant::DB_CONNECTION_DEFAULT));

        $tableName = $model->getTable();
        $prefix = data_get($dbConfig, 'prefix', ''); // 表前缀
        $fullTable = $prefix . $tableName;
        $fullDbTable = '`' . implode('`.`', [data_get($dbConfig, 'database', ''), $fullTable]) . '`';
        data_set($dbConfig, 'table', $tableName, false);
        data_set($dbConfig, 'full_table', $fullTable, false);
        data_set($dbConfig, 'full_db_table', $fullDbTable, false);

        $tableAlias = $fullDbTable;
        $fullTableAlias = $fullDbTable;
        if ($model::TABLE_ALIAS !== null) {
            $tableAlias = $model::TABLE_ALIAS;
            $fullTableAlias = $prefix . $tableAlias;
        }
        data_set($dbConfig, 'table_alias', $tableAlias, false);
        data_set($dbConfig, 'full_table_alias', $fullTableAlias, false);

        if ($model::TABLE_ALIAS !== null) {
            data_set($dbConfig, 'raw_from', $fullDbTable . ' as ' . $fullTableAlias, false);
            data_set($dbConfig, 'from', $tableName . ' as ' . $tableAlias, false);
        } else {
            data_set($dbConfig, 'raw_from', $fullDbTable, false);
            data_set($dbConfig, 'from', $tableName, false);
        }

        data_set($dbConfig, 'username', null);
        data_set($dbConfig, 'password', null);
        return $dbConfig;
    }

    /**
     * 构建自定义属性 whereExists.
     * @param array $whereFields where 数据
     * @param array $whereColumns 关联字段
     * @param array $extData 扩展数据
     * @param string $connection 数据库连接 默认：default
     * @return array
     */
    public static function buildWhereExists($whereFields, $whereColumns, $extData = [], $connection = Constant::DB_CONNECTION_DEFAULT)
    {
        $customizeWhere = [
            Constant::METHOD => 'whereExists',
            Constant::PARAMETERS => function ($query) use ($connection, $whereFields, $whereColumns, $extData) {
                $dbConfig = static::getDbConfig([], null, '', $connection);

                $query = $query->select(DB::raw(1))
                    ->from(DB::raw(data_get($dbConfig, 'raw_from', '')));

                $tableAlias = data_get($dbConfig, 'table_alias', '');
                foreach ($whereColumns as $whereColumn) {
                    $foreignKey = data_get($whereColumn, 'foreignKey');
                    $localKey = data_get($whereColumn, 'localKey');
                    $query = $query->whereColumn($tableAlias . Constant::LINKER . $foreignKey, $localKey);
                }

                foreach ($whereFields as $whereField) {
                    $keyWhere = Constant::DB_EXECUTION_PLAN_WHERE;
                    $_parameters = Constant::PARAMETER_ARRAY_DEFAULT;

                    $field = data_get($whereField, 'field');
                    $values = data_get($whereField, Constant::DB_COLUMN_VALUE);

                    $method = data_get($whereField, Constant::METHOD);
                    if ($method !== null) {
                        $keyWhere = $method;
                        $_parameters = data_get($whereField, Constant::PARAMETERS);
                    } else {
                        if (! empty($field)) {
                            if (is_array($values)) {
                                $values = array_unique($values);
                                $_parameters = [function ($query) use ($field, $values) {
                                    foreach ($values as $item) {
                                        $query->OrWhere($field, '=', $item);
                                    }
                                }];
                            } else {
                                $_parameters = [$field, 'like', '%' . $values . '%'];
                            }
                        }
                    }

                    $query = $query->{$keyWhere}(...$_parameters);
                }

                $joinData = data_get($extData, Constant::DB_EXECUTION_PLAN_JOIN_DATA, '');
                if ($joinData) {
                    foreach ($joinData as $joinItem) {
                        $table = data_get($joinItem, Constant::DB_EXECUTION_PLAN_TABLE, '');
                        $first = data_get($joinItem, Constant::DB_EXECUTION_PLAN_FIRST, '');
                        $operator = data_get($joinItem, Constant::DB_COLUMN_OPERATOR, null);
                        $second = data_get($joinItem, Constant::DB_EXECUTION_PLAN_SECOND, null);
                        $type = data_get($joinItem, Constant::DB_COLUMN_TYPE, 'inner');
                        $where = data_get($joinItem, Constant::DB_EXECUTION_PLAN_WHERE, false);
                        $query = $query->join($table, $first, $operator, $second, $type, $where);
                    }
                }

                $query = $query->where($tableAlias . Constant::LINKER . Constant::DB_COLUMN_STATUS, 1)
                    ->limit(1);
            },
        ];

        return [$customizeWhere];
    }

    /**
     * 获取where条件.
     * @param array $where
     * @return array
     */
    public static function getWhere($where = [])
    {
        return $where;
    }

    /**
     * 重命名表.
     * @param ConnectionInterface|string $connection 数据库连接
     * @param array $tableData ['原表名'=>'重命名后的表名'] 如:['pt_ali_online_products_last' => 'pt_ali_online_products',]
     * @throws Throwable
     */
    public static function renameTable(ConnectionInterface|string $connection = Constant::DB_CONNECTION_DEFAULT, array $tableData = []): bool
    {
        if (empty($tableData)) {
            return false;
        }

        //        Db::connection($connection)->transaction(function ($_connection) use ($connection, $tableData) {
        //            $db = config(Constant::DATABASES . Constant::LINKER . $connection . Constant::LINKER . Constant::DATABASE);
        //        $renameTableSql = 'RENAME TABLE {toTable} TO {_toTable}';
        $renameTableSql = 'RENAME TABLE {toTable} TO {tmpTable},
             {fromTable} TO {toTable};';
        $dbConnection = ($connection instanceof ConnectionInterface) ? $connection : DB::connection($connection);
        foreach ($tableData as $fromTable => $toTableData) {
            //            $_toTable = $toTable . '_' . date('YmdHis');
            //            $trans = [
            //                '{fromTable}' => $toTable,
            //                '{toTable}' => $_toTable,
            //            ];
            //            $dbConnection->statement(strtr($renameTableSql, $trans));
            $trans = [
                '{toTable}' => data_get($toTableData, 'toTable'),
                '{tmpTable}' => data_get($toTableData, 'tmpTable'),
                '{fromTable}' => $fromTable,
            ];

            $retry = 0;
            beginning:
            try {
                $dbConnection->statement(strtr($renameTableSql, $trans));
            } catch (Throwable $throwable) {
                if ($retry < 10) {
                    $retry = $retry + 1;
                    Coroutine::sleep(rand(2, 5));
                    goto beginning;
                }

                throw $throwable;
            }
        }

        //        });

        return true;
    }

    /**
     * 验证表是否存在，返回false则表不存在.
     * @param ConnectionInterface|string $connection 数据库连接
     * @param array $tableName ['要创建的表名'=>'模板表名'] 如:['pt_ali_online_products_last' => 'pt_ali_online_products',]
     * @throws Throwable
     */
    public static function existsTable(ConnectionInterface|string $connection = Constant::DB_CONNECTION_DEFAULT, string $tableName = ''): bool
    {
        if (empty($tableName)) {
            return false;
        }

        $tableSql = "SHOW TABLES LIKE '{tableName}'";
        $dbConnection = ($connection instanceof ConnectionInterface) ? $connection : DB::connection($connection);
        $trans = [
            '{tableName}' => $tableName,
        ];

        $retry = 0;
        beginning:
        try {
            $result = $dbConnection->select(strtr($tableSql, $trans));
            if (empty($result)) {
                return false;
            }
        } catch (Throwable $throwable) {
            if ($retry < 10) {
                $retry = $retry + 1;
                Coroutine::sleep(rand(2, 5));
                goto beginning;
            }

            throw $throwable;
        }
        return true;
    }

    /**
     * 创建表.
     * @param ConnectionInterface|string $connection 数据库连接
     * @param array $tableData ['要创建的表名'=>'模板表名'] 如:['pt_ali_online_products_last' => 'pt_ali_online_products',]
     * @param null|bool $isDrop 是否删除原表 true：是；false：否；默认：false
     * @param null|bool $isThrowableDropTable 是否异常删除表 true:是 false:否 默认：false
     * @param null|bool $isCreate 是否创建表 true：是；false：否；默认：true
     * @return bool 执行结果
     * @throws Throwable
     */
    public static function createTable(
        ConnectionInterface|string $connection = Constant::DB_CONNECTION_DEFAULT,
        array $tableData = [],
        ?bool $isDrop = false,
        ?bool $isThrowableDropTable = false,
        ?bool $isCreate = true
    ): bool {
        if (empty($tableData)) {
            return false;
        }

        $createTableSql = 'CREATE TABLE IF NOT EXISTS {fromTable} LIKE {toTable}';
        $dropTableSql = 'DROP TABLE IF EXISTS {fromTable}';
        $dbConnection = ($connection instanceof ConnectionInterface) ? $connection : DB::connection($connection);
        foreach ($tableData as $fromTable => $toTable) {
            $trans = [
                '{fromTable}' => $fromTable,
                '{toTable}' => $toTable,
            ];

            $retry = 0;
            beginning:
            try {
                if ($isDrop) {
                    $dbConnection->statement(strtr($dropTableSql, $trans));
                }

                if ($isCreate) {
                    $dbConnection->statement(strtr($createTableSql, $trans)); // , [$fromTable, $toTable]
                }
            } catch (Throwable $throwable) {
                if ($retry < 3) {
                    // 如果表损坏导致创建表失败，就先删除表后后再创建
                    if ($isThrowableDropTable === true && stripos($throwable->getMessage(), 'exists') !== false) {
                        $dbConnection->statement(strtr($dropTableSql, $trans));
                    }

                    $retry = $retry + 1;
                    Coroutine::sleep(rand(2, 3));
                    goto beginning;
                }

                throw $throwable;
            }
        }

        return true;
    }

    /**
     * 删除表.
     * @param ConnectionInterface|string $connection 数据库连接
     * @param array $tableData 如:['pt_ebay_online_products_20230108091643',...]
     * @throws Throwable
     */
    public static function dropDbTable(ConnectionInterface|string $connection = Constant::DB_CONNECTION_DEFAULT, array $tableData = []): array
    {
        $rs = [];
        if (empty($tableData)) {
            return $rs;
        }

        $dropTableSql = 'DROP TABLE IF EXISTS {table}';
        $dbConnection = ($connection instanceof ConnectionInterface) ? $connection : DB::connection($connection);

        foreach ($tableData as $table) {
            $trans = [
                '{table}' => $table,
            ];

            $retry = 0;
            beginning:
            try {
                $rs[$table] = $dbConnection->statement(strtr($dropTableSql, $trans));
            } catch (Throwable $throwable) {
                if ($retry < 10) {
                    $retry = $retry + 1;
                    Coroutine::sleep(rand(2, 5));
                    goto beginning;
                }

                $rs[$table] = $throwable;

                go(function () use ($throwable) {
                    throw $throwable;
                });
            }
        }

        return $rs;
    }

    /**
     * 处理数据库配置.
     */
    public static function handleDbConfig(null|array|string $connection = null, null|array|string $table = null): array
    {
        return call([static::getModelAlias(), 'handleDbConfig'], [$connection, $table]);
    }

    /**
     * 获取分布式锁key.
     * @param array|string $connection 数据库连接
     * @param array|string $table 表
     * @param array $lockKeys 扩展key
     * @return string
     */
    public static function getLockKey(array|string $connection, array|string $table, array $lockKeys = [])
    {
        $prefix = '{' . config('app_name') . ':' . config('app_env') . '}';
        return strtolower(
            implode(
                ':',
                array_filter(
                    Arr::collapse(
                        [
                            [$prefix, 'lock'],
                            is_array($connection) ? $connection : [$connection],
                            is_array($table) ? $table : [$table],
                            $lockKeys,
                        ]
                    )
                )
            )
        );
    }

    /**
     * 清除动态分表建表 Redis 标记（swap/drop 后避免脏缓存跳过 CREATE TABLE）.
     * @param string $connection 数据库连接池的名称=>databases.$connection
     * @param string $table 没有前缀的表名
     */
    public static function clearCreateTableMarker(string $connection, string $table): void
    {
        if ($connection === '' || $table === '') {
            return;
        }

        $key = static::getLockKey($connection, $table, [Constant::CACHE_CREATE_TABLE_MARKER]);
        static::getCacheDriver(Constant::CACHE_CONNECTION_POOL_TASK)->delete($key);
    }

    /**
     * 动态创建表.
     * @param array|string $connection 数据库连接池的名称=>databases.$connection
     * @param array|string $table 没有前缀的表名
     * @param null|bool $isThrowableDropTable 是否异常删除表 true:是 false:否 默认：false
     * @param null|bool $isCompulsionCreateTable 是否强制创建表 true:是 false:否 默认：false
     * @param null|string $tableTemplate 表模版
     * @param null|string $tablePrefix 表前缀
     * @return bool|null
     */
    public static function handleDynamicCreateTable(
        array|string $connection,
        array|string $table,
        ?bool $isThrowableDropTable = false,
        ?bool $isCompulsionCreateTable = false,
        ?string $tableTemplate = null,
        ?string $tablePrefix = null
    ): null|bool {
        $isCreateTableSuccessful = null;

        $tableTemplate = $tableTemplate === null ? config(Constant::DATABASES . Constant::LINKER . $connection . Constant::LINKER . 'table_template' . Constant::LINKER . static::getModelAlias()::TABLE_PREFIX) : $tableTemplate;
        if (empty($tableTemplate)) {
            return $isCreateTableSuccessful;
        }
        $tablePrefix = $tablePrefix === null ? config(Constant::DATABASES . Constant::LINKER . $connection . Constant::LINKER . 'prefix') : $tablePrefix;
        $tableData = [
            $tablePrefix . $table => $tableTemplate,
        ];

        // 如果不是强制创建表，就判断表缓存是否存在
        if (! $isCompulsionCreateTable) {
            $key = static::getLockKey($connection, $table, [Constant::CACHE_CREATE_TABLE_MARKER]);
            $expiryTime = 86400; // 默认缓存 24小时

            $retryHasCreateTableMarker = 0;
            hasCreateTableMarkerBeginning:
            try {
                $redis = static::getCacheDriver(Constant::CACHE_CONNECTION_POOL_TASK);
                // 如果表缓存存在，就直接返回创建表成功
                if ($redis->has($key)) {
                    return true;
                }
            } catch (Throwable $throwable) {
                if ($retryHasCreateTableMarker < 2) {
                    ++$retryHasCreateTableMarker;
                    Coroutine::sleep(rand(1, 3));
                    goto hasCreateTableMarkerBeginning;
                }

                go(function () use ($throwable) {
                    throw $throwable;
                });
            }
        }

        // 创建表
        $retryCreateTable = 0;
        createTableBeginning:
        try {
            $isCreateTableSuccessful = static::createTable($connection, $tableData, false, $isThrowableDropTable);
        } catch (Throwable $throwable) {
            if ($retryCreateTable < 5) {
                ++$retryCreateTable;
                Coroutine::sleep(rand(1, 5));
                goto createTableBeginning;
            }

            go(function () use ($throwable) {
                throw $throwable;
            });

            $isCreateTableSuccessful = false;
        }

        // 设置表存在的缓存
        // 如果创建表成功，并且不是强制创建表，就设置表存在的缓存
        if ($isCreateTableSuccessful && ! $isCompulsionCreateTable) {
            $retryCreateTableMarker = 0;
            setCreateTableMarkerBeginning:
            try {
                $redis->set($key, 1, $expiryTime);
            } catch (Throwable $throwable) {
                if ($retryCreateTableMarker < 2) {
                    ++$retryCreateTableMarker;
                    Coroutine::sleep(rand(1, 3));
                    goto setCreateTableMarkerBeginning;
                }

                go(function () use ($throwable) {
                    throw $throwable;
                });
            }
        }

        return $isCreateTableSuccessful;
    }

    /**
     * 处理数据库连接和表参数.
     * @param array|string $connection 数据库连接 默认：default
     * @param array|string $table 表名
     * @param null|bool $isThrowableDropTable 是否异常删除表 true:是 false:否 默认：false
     * @param null|bool $isCompulsionCreateTable 是否强制创建表 true:是 false:否 默认：false
     * @return array
     * @throws Throwable
     */
    public static function handleParameters(
        array|string $connection,
        array|string $table,
        ?bool $isThrowableDropTable = false,
        ?bool $isCompulsionCreateTable = false
    ) {
        $platform = $connection;
        $_table = $table;

        $baseConfig = static::handleDbConfig($connection, $table);
        $connection = data_get($baseConfig, Constant::CONNECTION);
        $table = data_get($baseConfig, Constant::DB_EXECUTION_PLAN_TABLE);

        static::handleDynamicCreateTable($connection, $table, $isThrowableDropTable, $isCompulsionCreateTable);

        return $baseConfig;
    }

    /**
     * 添加.
     * @param array|string $connection 数据库连接 默认：default
     * @param array|string $table 表名 默认使用model配置的表名
     * @return null|mixed|Model|Relation|string
     */
    public static function getCurrentModel(array|string $connection, array|string $table)
    {
        //                static::handleParameters($connection, $table);

        $retry = 0;
        beginning:
        try {
            return static::getModel($connection, $table);
        } catch (Throwable $throwable) {
            if ($retry < 10) {
                $retry = $retry + 1;
                Coroutine::sleep(rand(2, 5));
                goto beginning;
            }

            throw $throwable;
        }
    }

    /**
     * 删除表.
     * @param array|string $connection 数据库连接 默认：default
     * @param array|string $table 表名 默认使用model配置的表名
     * @param null|bool $isDrop 是否删除原表 true：是；false：否；默认：true
     * @param null|bool $isThrowableDropTable 是否异常删除表 true:是 false:否 默认：false
     * @param null|bool $isCreate 是否创建表 true：是；false：否；默认：true
     * @return bool|int 执行结果
     */
    public static function dropTable(
        array|string $connection,
        array|string $table,
        ?bool $isDrop = true,
        ?bool $isThrowableDropTable = false,
        ?bool $isCreate = true
    ) {
        $platform = $connection;
        $_table = $table;

        $baseConfig = static::handleDbConfig($connection, $table);
        $connection = data_get($baseConfig, Constant::CONNECTION);
        $table = data_get($baseConfig, Constant::DB_EXECUTION_PLAN_TABLE);

        $tableData = [
            config(Constant::DATABASES . Constant::LINKER . $connection . Constant::LINKER . 'prefix') . $table => config(Constant::DATABASES . Constant::LINKER . $connection . Constant::LINKER . 'table_template' . Constant::LINKER . static::getModelAlias()::TABLE_PREFIX),
        ];

        $rs = static::createTable($connection, $tableData, $isDrop, $isThrowableDropTable, $isCreate);

        $key = static::getLockKey($connection, $table, [Constant::CACHE_CREATE_TABLE_MARKER]);
        $expiryTime = 86400; // 默认缓存 24小时
        //        var_dump(__METHOD__, $key, $isDrop, $isThrowableDropTable, $isCreate);

        $retryNum = 0;
        dropTableMarkerBeginning:
        try {
            $redis = static::getCacheDriver(Constant::CACHE_CONNECTION_POOL_TASK);
            $redis->delete($key);

            if ($isCreate) {
                $redis->set($key, 1, $expiryTime);
            }
        } catch (Throwable $throwable) {
            if ($retryNum < 10) {
                ++$retryNum;
                Coroutine::sleep(rand(1, 10));
                goto dropTableMarkerBeginning;
            }

            go(function () use ($throwable) {
                throw $throwable;
            });
        }

        return $rs;
    }

    /**
     * 清空表.
     * @param array|string $connection 数据库连接 默认：default
     * @param array|string $table 表名 默认使用model配置的表名
     * @return mixed
     * @throws Throwable
     */
    public static function truncate(array|string $connection, array|string $table)
    {
        $retryTruncate = 0;
        truncateBeginning:
        try {
            return static::getCurrentModel($connection, $table)->truncate();
        } catch (Throwable $throwable) {
            if ($retryTruncate < 10) {
                $retryTruncate = $retryTruncate + 1;
                Coroutine::sleep(rand(1, 10));
                goto truncateBeginning;
            }

            throw $throwable;
        }

        //        $method = __FUNCTION__;
        //        $lockParameters = [
        //            function () use ($method, $connection, $table) {
        // //                loger('sys', 'sys')->debug(sprintf('[' . static::class . '::' . $method . '] [connection: %s] [table: %s].', $connection, static::pack($table)));
        //
        //                $retryTruncate = 0;
        //                truncateBeginning:
        //                try {
        //                    return static::getCurrentModel($connection, $table)->truncate();
        //                } catch (\Throwable $throwable) {
        //                    if ($retryTruncate < 10) {
        //                        $retryTruncate = $retryTruncate + 1;
        //                        Coroutine::sleep(rand(1, 10));
        //                        goto truncateBeginning;
        //                    }
        //
        //                    throw $throwable;
        //                }
        //            }
        //        ];
        //
        //        $baseConfig = static::handleDbConfig($connection, $table);
        //        $connection = data_get($baseConfig, Constant::CONNECTION);
        //        $table = data_get($baseConfig, Constant::DB_EXECUTION_PLAN_TABLE);
        //
        //        return static::handleLock([static::getLockKey($connection, $table, [$method])], $lockParameters);
    }

    /**
     * 添加.
     * @param array|string $connection 数据库连接 默认：default
     * @param array|string $table 表名 默认使用model配置的表名
     * @param array $data 数据
     * @param null|bool $isGetId 是否返回 id true:是 false:否
     * @param null|bool $isThrowableDropTable 是否异常删除表 true:是 false:否 默认：false
     * @return bool|int
     */
    public static function insertData(
        array|string $connection,
        array|string $table,
        array $data,
        ?bool $isGetId = false,
        ?bool $isThrowableDropTable = false
    ) {
        //        static::handleParameters($connection, $table, $isThrowableDropTable);

        return static::insert($data, $isGetId, $connection, $table);
    }

    /**
     * 更新.
     * @param array|string $connection 数据库连接 默认：default
     * @param array|string $table 表名 默认使用model配置的表名
     * @param array|string $where 更新的条件
     * @param array $data 更新的数据
     * @param null|bool $isThrowableDropTable 是否异常删除表 true:是 false:否 默认：false
     * @return bool
     */
    public static function updateData(
        array|string $connection,
        array|string $table,
        array|string $where,
        array $data,
        ?array $handleData = [],
        ?bool $isThrowableDropTable = false
    ) {
        //        static::handleParameters($connection, $table, $isThrowableDropTable);

        return static::update($where, $data, $handleData, $connection, $table);
    }

    /**
     * 删除.
     * @param array|string $connection 数据库连接 默认：default
     * @param array|string $table 表名 默认使用model配置的表名
     * @param array|string $where 删除条件
     * @param null|array $handleData 执行数据库操作前必须通过的校验
     * @param null|bool $isThrowableDropTable 是否异常删除表 true:是 false:否 默认：false
     * @return bool|int
     * @throws Throwable
     */
    public static function deleteData(
        array|string $connection,
        array|string $table,
        array|string $where,
        ?array $handleData = [],
        ?bool $isThrowableDropTable = false
    ) {
        //        static::handleParameters($connection, $table, $isThrowableDropTable);

        return static::delete($where, $handleData, $connection, $table); // 逻辑删除
    }

    /**
     * @param array|string $connection 数据库连接 默认：default
     * @param array|string $table 表名 默认使用model配置的表名
     * @param array|string $where where条件
     * @param array $data 数据
     * @param null|array $handleData 执行数据库操作前必须通过的校验
     * @param null|bool $isThrowableDropTable 是否异常删除表 true:是 false:否 默认：false
     * @return array [
     *               'lock' => $lock,
     *               'dbOperation' => data_get($rs, 'dbOperation', 'no'),
     *               'data' => $rs,
     *               ];
     * @throws Throwable
     */
    public static function updateOrCreateData(
        array|string $connection,
        array|string $table,
        array|string $where,
        array $data,
        ?array $handleData = [],
        ?bool $isThrowableDropTable = false
    ) {
        //        static::handleParameters($connection, $table, $isThrowableDropTable);

        return static::updateOrCreate($where, $data, $handleData, $connection, $table); // 更新或者新增记录
    }

    public static function handleDeleteTableData(
        string $where = '',
        array|string $delWhere = [],
        array|string $connection = Constant::DB_CONNECTION_DEFAULT,
        null|array|string $table = null,
        bool $isHandle = false,
        bool $isDelBak = true,
        ?array $parameters = [],
        ?string $make = null,
        ?Relation &$relation = null,
        ?array $dbConfig = []
    ) {
        // -- 1. 创建新表
        // DROP TABLE IF EXISTS table_new;
        // CREATE TABLE IF NOT EXISTS table_new LIKE table_src;
        //
        // -- 2. 插入保留数据（这里假设保留最近10天数据）
        // INSERT INTO table_new
        // SELECT * FROM table_src
        // WHERE update_time >= DATE_SUB(NOW(), INTERVAL 10 DAY);
        //
        // -- 3. 校验行数（可选）
        // SELECT 'new' AS table_name, COUNT(*) AS `row_count` FROM table_new
        // UNION ALL
        // SELECT 'old_keep' AS table_name, COUNT(*) AS `row_count` FROM table_src WHERE update_time >= DATE_SUB(NOW(), INTERVAL 10 DAY);
        //
        // -- 4. 切换表
        // RENAME TABLE table_src TO table_bak,
        //             table_new TO table_src;
        //
        // -- 5. 清理旧表（确认无误后执行）
        // DROP TABLE table_bak;

        $model = static::getModel($connection, $table, $parameters, $make, $relation, $dbConfig);

        $connectionName = $model->getConnectionName();
        $table = config(Constant::DATABASES . Constant::LINKER . $connectionName . Constant::LINKER . 'prefix') . $model->getTable();
        $connectionInstance = $model->getConnection();

        $tableNew = $table . '_new_handle_delete_table_data';
        $tableOld = $table . '_bak_handle_delete_table_data';

        $sqlData = [
            function () use ($connectionInstance, $model, $delWhere) {
                // 启用 SQL 数据记录功能
                $connectionInstance->enableQueryLog();

                // 判断是否存在需要删除的记录
                $rs = $model->buildWhere($delWhere)->select([DB::raw('1')])->first();

                $queryLog = Arr::last($connectionInstance->getRawQueryLog()); // 打印最后一条 SQL 相关数据

                $connectionInstance->disableQueryLog();
                $connectionInstance->flushQueryLog();

                $sql = data_get($queryLog, ['raw_query']) ?? '';

                //                var_dump('delWhere=======', $sql, $queryLog);

                return [
                    'sql' => $sql, // 打印最后一条 SQL 相关数据
                    'isHandle' => ! empty($rs) ? true : false,
                ];
            },

            "DROP TABLE IF EXISTS {$tableNew};",
            "CREATE TABLE IF NOT EXISTS {$tableNew} LIKE {$table};",
            "INSERT INTO {$tableNew} SELECT * FROM {$table} WHERE ({$where});",

            function () use ($connectionInstance, $tableNew, $table, $where) {
                $sql = "SELECT COUNT(*) AS `row_count` FROM {$tableNew}
UNION ALL
SELECT COUNT(*) AS `row_count` FROM {$table} WHERE ({$where});";

                $data = $connectionInstance->select($sql);

                $_count = [];
                foreach ($data as $row) {
                    $_count[] = data_get($row, ['row_count'], 0);
                }

                //                var_dump('======handleDrop======', $sql, $data, $_count);

                $_count = array_unique($_count);
                //                var_dump($_count);

                return [
                    'sql' => $sql,
                    'isHandle' => count($_count) == 1 ? true : false,
                ];
            },

            "DROP TABLE IF EXISTS {$tableOld};",
            "RENAME TABLE {$table} TO {$tableOld},{$tableNew} TO {$table};",
        ];

        if ($isDelBak) {// 如果要删除备份，就执行删除备份的动作
            $sqlData[] = "DROP TABLE IF EXISTS {$tableOld};";
        }

        $rs = [];
        if ($isHandle) {
            foreach ($sqlData as $sql) {
                $_isHandle = null;

                if ($sql instanceof Closure) {
                    $result = call($sql, []);

                    $_isHandle = data_get($result, ['isHandle'], true);
                    $sql = data_get($result, ['sql'], '');
                    $rs[$sql][] = $_isHandle;
                } else {
                    $rs[$sql][] = $_isHandle = $connectionInstance->statement($sql);
                }

                if ($_isHandle !== true) {// 如果执行失败，就停止后续所有的操作
                    break;
                }
            }
        }

        //        var_dump([
        //            'table' => $table,
        //            'connectionName' => $connectionName,
        // //            'sqlData' => $sqlData,
        //            'rs' => $rs,
        //        ]);
        return [
            'table' => $table,
            'connectionName' => $connectionName,
            'sqlData' => $sqlData,
            'rs' => $rs,
        ];
    }
}
