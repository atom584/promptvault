<?php
declare(strict_types=1);

function get_stats(): array
{
    $row = db()->query(
        "SELECT
            (SELECT COUNT(*) FROM companies) AS companies,
            COUNT(*) AS chats,
            COALESCE(SUM(ch.platform = 'chatgpt'), 0) AS chatgpt,
            COALESCE(SUM(ch.platform = 'gemini'), 0) AS gemini,
            COALESCE(SUM(ch.platform = 'custom'), 0) AS custom,
            COALESCE(SUM(ch.is_favorite = 1), 0) AS favorites
         FROM chats ch"
    )->fetch();

    return [
        'companies' => (int) ($row['companies'] ?? 0),
        'chats' => (int) ($row['chats'] ?? 0),
        'chatgpt' => (int) ($row['chatgpt'] ?? 0),
        'gemini' => (int) ($row['gemini'] ?? 0),
        'custom' => (int) ($row['custom'] ?? 0),
        'favorites' => (int) ($row['favorites'] ?? 0),
    ];
}

/** @return array<int,array<string,mixed>> */
function get_companies_with_counts(string $search = ''): array
{
    $sql = "SELECT co.*,
                   COUNT(ch.id) AS chat_count,
                   COALESCE(SUM(ch.is_favorite = 1), 0) AS favorite_count
            FROM companies co
            LEFT JOIN chats ch ON ch.company_id = co.id";
    $params = [];

    if ($search !== '') {
        $sql .= " WHERE LOCATE(?, co.name) > 0 OR LOCATE(?, COALESCE(co.description, '')) > 0";
        $params = [$search, $search];
    }

    $sql .= " GROUP BY co.id ORDER BY co.name ASC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['chat_count'] = (int) $row['chat_count'];
        $row['favorite_count'] = (int) $row['favorite_count'];
    }
    unset($row);

    return $rows;
}

/** Companies with their chat links, used by the sidebar accordion. */
function get_sidebar_companies(): array
{
    $companies = get_companies_with_counts();
    if (!$companies) {
        return [];
    }

    $chats = db()->query(
        "SELECT ch.id, ch.company_id, ch.name, ch.platform, ch.custom_platform, ch.url, ch.is_favorite
         FROM chats ch
         ORDER BY ch.is_favorite DESC, ch.name ASC"
    )->fetchAll();

    $grouped = [];
    foreach ($chats as $chat) {
        $grouped[(int) $chat['company_id']][] = $chat;
    }

    foreach ($companies as &$company) {
        $company['chats'] = $grouped[(int) $company['id']] ?? [];
    }
    unset($company);

    return $companies;
}

/**
 * Shared WHERE builder for chat listings.
 *
 * @param array{q?:string,company?:int|null,platform?:string,favorite?:bool} $filters
 * @return array{0:string,1:array<int,mixed>}
 */
function build_chat_where(array $filters): array
{
    $where = ['1 = 1'];
    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = "(LOCATE(?, ch.name) > 0
            OR LOCATE(?, COALESCE(ch.description, '')) > 0
            OR LOCATE(?, ch.url) > 0
            OR LOCATE(?, COALESCE(ch.custom_platform, '')) > 0
            OR LOCATE(?, co.name) > 0)";
        array_push($params, $q, $q, $q, $q, $q);
    }

    $company = isset($filters['company']) ? (int) $filters['company'] : 0;
    if ($company > 0) {
        $where[] = 'ch.company_id = ?';
        $params[] = $company;
    }

    $platform = (string) ($filters['platform'] ?? '');
    if (in_array($platform, platform_keys(), true)) {
        $where[] = 'ch.platform = ?';
        $params[] = $platform;
    }

    if (!empty($filters['favorite'])) {
        $where[] = 'ch.is_favorite = 1';
    }

    return [implode(' AND ', $where), $params];
}

/** @return array<int,array<string,mixed>> */
function get_chats(array $filters = []): array
{
    [$whereSql, $params] = build_chat_where($filters);

    $sorts = [
        'newest' => 'ch.created_at DESC, ch.id DESC',
        'oldest' => 'ch.created_at ASC, ch.id ASC',
        'name' => 'ch.name ASC, ch.id ASC',
        'company' => 'co.name ASC, ch.is_favorite DESC, ch.name ASC',
    ];
    $sortKey = (string) ($filters['sort'] ?? 'newest');
    $orderBy = $sorts[$sortKey] ?? $sorts['newest'];

    $sql = "SELECT ch.*, co.name AS company_name, co.icon AS company_icon, co.color AS company_color, co.logo_path AS company_logo_path
            FROM chats ch
            INNER JOIN companies co ON co.id = ch.company_id
            WHERE {$whereSql}
            ORDER BY {$orderBy}";

    $limit = isset($filters['limit']) ? max(1, (int) $filters['limit']) : null;
    if ($limit !== null) {
        $offset = max(0, (int) ($filters['offset'] ?? 0));
        $sql .= " LIMIT {$limit} OFFSET {$offset}";
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function count_chats(array $filters = []): int
{
    [$whereSql, $params] = build_chat_where($filters);

    $sql = "SELECT COUNT(*)
            FROM chats ch
            INNER JOIN companies co ON co.id = ch.company_id
            WHERE {$whereSql}";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function get_chat_row(int $id): ?array
{
    $stmt = db()->prepare(
        "SELECT ch.*, co.name AS company_name, co.icon AS company_icon, co.color AS company_color, co.logo_path AS company_logo_path
         FROM chats ch
         INNER JOIN companies co ON co.id = ch.company_id
         WHERE ch.id = ?"
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_company_row(int $id): ?array
{
    $stmt = db()->prepare(
        "SELECT co.*,
                COUNT(ch.id) AS chat_count,
                COALESCE(SUM(ch.is_favorite = 1), 0) AS favorite_count
         FROM companies co
         LEFT JOIN chats ch ON ch.company_id = co.id
         WHERE co.id = ?
         GROUP BY co.id"
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['chat_count'] = (int) $row['chat_count'];
    $row['favorite_count'] = (int) $row['favorite_count'];
    return $row;
}

/** All chats grouped by company id, favourites first. Used by company cards. */
function get_chats_grouped_by_company(): array
{
    $rows = db()->query(
        "SELECT ch.*, co.name AS company_name, co.icon AS company_icon, co.color AS company_color, co.logo_path AS company_logo_path
         FROM chats ch
         INNER JOIN companies co ON co.id = ch.company_id
         ORDER BY ch.is_favorite DESC, ch.name ASC"
    )->fetchAll();

    $grouped = [];
    foreach ($rows as $row) {
        $grouped[(int) $row['company_id']][] = $row;
    }
    return $grouped;
}

function get_company_options(): array
{
    return db()->query("SELECT id, name, icon, color, logo_path FROM companies ORDER BY name ASC")->fetchAll();
}

function find_user_by_username(string $username): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function find_user_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}
