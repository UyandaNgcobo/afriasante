<?php
require_once __DIR__ . '/config.php';

function getDB(): mysqli {
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('AfriAsante DB connection failed: ' . $e->getMessage());
            http_response_code(503);
            $detail = APP_ENV === 'development' ? '<p><small>' . htmlspecialchars($e->getMessage()) . '</small></p>' : '';
            die('<div style="font-family:sans-serif;padding:2rem;max-width:560px;margin:3rem auto;">
                 <h2 style="color:#8B0A3C;">We will be right back</h2>
                 <p>The site is temporarily unavailable. Please try again in a few minutes.</p>' . $detail . '</div>');
        }
    }
    return $conn;
}

// ── Safe query helpers ────────────────────────
// Parameter types are inferred from the PHP values (int => i, float => d, else s),
// so a hand-written type string can never drift out of sync with the parameters.
// The legacy $types argument is accepted for backward compatibility and ignored.

function dbInferTypes(array $params): string {
    $t = '';
    foreach ($params as $p) {
        $t .= is_int($p) || is_bool($p) ? 'i' : (is_float($p) ? 'd' : 's');
    }
    return $t;
}

function dbQuery(string $sql, array $params = [], string $types = ''): mysqli_stmt|false {
    $db   = getDB();
    $stmt = $db->prepare($sql);
    if (!$stmt) return false;
    if ($params) {
        $params = array_map(fn($p) => is_bool($p) ? (int)$p : $p, array_values($params));
        $stmt->bind_param(dbInferTypes($params), ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function dbFetchAll(string $sql, array $params = [], string $types = ''): array {
    $stmt = dbQuery($sql, $params);
    if (!$stmt) return [];
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function dbFetchOne(string $sql, array $params = [], string $types = ''): array|null {
    $stmt = dbQuery($sql, $params);
    if (!$stmt) return null;
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function dbValue(string $sql, array $params = [], $default = null) {
    $row = dbFetchOne($sql, $params);
    return $row ? reset($row) : $default;
}

function dbInsert(string $sql, array $params = [], string $types = ''): int {
    $stmt = dbQuery($sql, $params);
    if (!$stmt) return 0;
    $id = (int) getDB()->insert_id;
    $stmt->close();
    return $id;
}

function dbExecute(string $sql, array $params = [], string $types = ''): bool {
    $stmt = dbQuery($sql, $params);
    if (!$stmt) return false;
    $stmt->close();
    return true;
}

/** Run $fn inside a transaction; rolls back and rethrows on failure. */
function dbTransaction(callable $fn) {
    $db = getDB();
    $db->begin_transaction();
    try {
        $result = $fn();
        $db->commit();
        return $result;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function dbTableExists(string $table): bool {
    return (bool) dbFetchOne('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$table]);
}

function dbColumnExists(string $table, string $column): bool {
    return (bool) dbFetchOne('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [$table, $column]);
}
