<?php
declare(strict_types=1);

/**
 * Append an "AND column IN (...)" filter to a query.
 * $ids === null means no restriction (whole owner workspace).
 *
 * @param array<int,int>|null $ids
 */
function scope_ids_clause(string $column, ?array $ids, array &$params): string
{
    if ($ids === null) {
        return '';
    }
    if (!$ids) {
        return ' AND 1 = 0';
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    foreach ($ids as $id) {
        $params[] = (int) $id;
    }
    return ' AND ' . $column . ' IN (' . $marks . ')';
}

/**
 * Read one id list from a workspace scope (null = unrestricted).
 *
 * @param array{companies?:?array<int,int>,projects?:?array<int,int>,chats?:?array<int,int>}|null $scope
 * @return array<int,int>|null
 */
function scope_list(?array $scope, string $key): ?array
{
    if ($scope === null) {
        return null;
    }
    $ids = $scope[$key] ?? null;
    return $ids === null ? null : array_values(array_map('intval', (array) $ids));
}

function get_stats(int $ownerId, ?array $scope = null): array
{
    $companyIds = scope_list($scope, 'companies');
    $projectIds = scope_list($scope, 'projects');
    $chatIds = scope_list($scope, 'chats');

    $run = static function (string $sql, array $params): int {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    };

    $cParams = [$ownerId];
    $cWhere = 'co.user_id = ?' . scope_ids_clause('co.id', $companyIds, $cParams);

    $pParams = $cParams;
    $pWhere = $cWhere . scope_ids_clause('p.id', $projectIds, $pParams);

    $chParams = $cParams;
    $chWhere = $cWhere . scope_ids_clause('ch.id', $chatIds, $chParams);
    $chatsFrom = 'FROM chats ch INNER JOIN companies co ON co.id = ch.company_id WHERE ' . $chWhere;

    return [
        'companies' => $run('SELECT COUNT(*) FROM companies co WHERE ' . $cWhere, $cParams),
        'projects' => $run('SELECT COUNT(*) FROM projects p INNER JOIN companies co ON co.id = p.company_id WHERE ' . $pWhere, $pParams),
        'chats' => $run('SELECT COUNT(*) ' . $chatsFrom, $chParams),
        'chatgpt' => $run("SELECT COALESCE(SUM(ch.platform = 'chatgpt'), 0) " . $chatsFrom, $chParams),
        'gemini' => $run("SELECT COALESCE(SUM(ch.platform = 'gemini'), 0) " . $chatsFrom, $chParams),
        'custom' => $run("SELECT COALESCE(SUM(ch.platform = 'custom'), 0) " . $chatsFrom, $chParams),
        'favorites' => $run('SELECT COALESCE(SUM(ch.is_favorite = 1), 0) ' . $chatsFrom, $chParams),
    ];
}

/** @return array<int,array<string,mixed>> */
function get_companies_with_counts(int $ownerId, string $search = '', ?array $scope = null): array
{
    $companyIds = scope_list($scope, 'companies');
    $chatIds = scope_list($scope, 'chats');

    $params = [];
    $chatJoin = scope_ids_clause('ch.id', $chatIds, $params);
    $sql = "SELECT co.*,
                   COUNT(ch.id) AS chat_count,
                   COALESCE(SUM(ch.is_favorite = 1), 0) AS favorite_count
            FROM companies co
            LEFT JOIN chats ch ON ch.company_id = co.id" . $chatJoin . "
            WHERE co.user_id = ?";
    $params[] = $ownerId;

    if ($search !== '') {
        $sql .= " AND (LOCATE(?, co.name) > 0 OR LOCATE(?, COALESCE(co.description, '')) > 0)";
        array_push($params, $search, $search);
    }
    $sql .= scope_ids_clause('co.id', $companyIds, $params);

    $sql .= " GROUP BY co.id ORDER BY co.sort_order ASC, co.name ASC";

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

/** Companies with chat counts and their projects, used by the sidebar dropdown. */
function get_sidebar_companies(int $ownerId, ?array $scope = null): array
{
    $companies = get_companies_with_counts($ownerId, '', $scope);
    $companyIds = scope_list($scope, 'companies');
    $projectIds = scope_list($scope, 'projects');
    $chatIds = scope_list($scope, 'chats');

    $params = [];
    $chatJoin = scope_ids_clause('ch.id', $chatIds, $params);
    $sql = "SELECT p.id, p.company_id, p.name, COUNT(ch.id) AS chat_count
         FROM projects p
         INNER JOIN companies co ON co.id = p.company_id
         LEFT JOIN chats ch ON ch.project_id = p.id" . $chatJoin . "
         WHERE co.user_id = ?";
    $params[] = $ownerId;
    $sql .= scope_ids_clause('co.id', $companyIds, $params);
    $sql .= scope_ids_clause('p.id', $projectIds, $params);
    $sql .= " GROUP BY p.id
         ORDER BY p.sort_order ASC, p.name ASC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $projects = $stmt->fetchAll();

    $byCompany = [];
    foreach ($projects as $project) {
        $project['id'] = (int) $project['id'];
        $project['company_id'] = (int) $project['company_id'];
        $project['chat_count'] = (int) $project['chat_count'];
        $byCompany[$project['company_id']][] = $project;
    }
    foreach ($companies as &$company) {
        $company['projects'] = $byCompany[(int) $company['id']] ?? [];
    }
    unset($company);

    return $companies;
}

/**
 * Projects with company info and chat counts.
 *
 * @return array<int,array<string,mixed>>
 */
function get_projects_with_counts(int $ownerId, ?array $scope = null): array
{
    $companyIds = scope_list($scope, 'companies');
    $projectIds = scope_list($scope, 'projects');
    $chatIds = scope_list($scope, 'chats');

    $params = [];
    $chatJoin = scope_ids_clause('ch.id', $chatIds, $params);
    $sql = "SELECT p.*, co.name AS company_name, co.icon AS company_icon, co.color AS company_color, co.logo_path AS company_logo_path,
                COUNT(ch.id) AS chat_count
         FROM projects p
         INNER JOIN companies co ON co.id = p.company_id
         LEFT JOIN chats ch ON ch.project_id = p.id" . $chatJoin . "
         WHERE co.user_id = ?";
    $params[] = $ownerId;
    $sql .= scope_ids_clause('co.id', $companyIds, $params);
    $sql .= scope_ids_clause('p.id', $projectIds, $params);
    $sql .= " GROUP BY p.id
         ORDER BY co.sort_order ASC, co.name ASC, p.sort_order ASC, p.name ASC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_project_row(int $id, int $ownerId, ?array $scope = null): ?array
{
    $companyIds = scope_list($scope, 'companies');
    $projectIds = scope_list($scope, 'projects');
    $chatIds = scope_list($scope, 'chats');

    $params = [];
    $chatSub = scope_ids_clause('ch.id', $chatIds, $params);
    $sql = "SELECT p.*, co.name AS company_name, co.icon AS company_icon, co.color AS company_color, co.logo_path AS company_logo_path,
                (SELECT COUNT(*) FROM chats ch WHERE ch.project_id = p.id{$chatSub}) AS chat_count
         FROM projects p
         INNER JOIN companies co ON co.id = p.company_id
         WHERE p.id = ? AND co.user_id = ?";
    array_push($params, $id, $ownerId);
    $sql .= scope_ids_clause('p.company_id', $companyIds, $params);
    $sql .= scope_ids_clause('p.id', $projectIds, $params);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['chat_count'] = (int) $row['chat_count'];
    return $row;
}

/** @return array<int,array<string,mixed>> */
function get_project_options(int $ownerId, int $companyId = 0, ?array $scope = null): array
{
    $companyIds = scope_list($scope, 'companies');
    $projectIds = scope_list($scope, 'projects');

    if ($companyId > 0) {
        $params = [$companyId, $ownerId];
        $sql = 'SELECT p.id, p.name, p.company_id, co.name AS company_name
             FROM projects p
             INNER JOIN companies co ON co.id = p.company_id
             WHERE p.company_id = ? AND co.user_id = ?';
        $sql .= scope_ids_clause('p.company_id', $companyIds, $params);
        $sql .= scope_ids_clause('p.id', $projectIds, $params);
        $sql .= ' ORDER BY p.sort_order ASC, p.name ASC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    $params = [$ownerId];
    $sql = 'SELECT p.id, p.name, p.company_id, co.name AS company_name
         FROM projects p
         INNER JOIN companies co ON co.id = p.company_id
         WHERE co.user_id = ?';
    $sql .= scope_ids_clause('co.id', $companyIds, $params);
    $sql .= scope_ids_clause('p.id', $projectIds, $params);
    $sql .= ' ORDER BY co.sort_order ASC, co.name ASC, p.sort_order ASC, p.name ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Shared WHERE builder for chat listings.
 *
 * @param array{q?:string,company?:int|null,project?:int,platform?:string,favorite?:bool} $filters
 * @return array{0:string,1:array<int,mixed>}
 */
function build_chat_where(array $filters, int $ownerId, ?array $scope = null): array
{
    $companyIds = scope_list($scope, 'companies');
    $chatIds = scope_list($scope, 'chats');

    $where = ['co.user_id = ?'];
    $params = [$ownerId];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = "(LOCATE(?, ch.name) > 0
            OR LOCATE(?, COALESCE(ch.description, '')) > 0
            OR LOCATE(?, ch.url) > 0
            OR LOCATE(?, COALESCE(ch.custom_platform, '')) > 0
            OR LOCATE(?, co.name) > 0
            OR LOCATE(?, COALESCE(p.name, '')) > 0)";
        array_push($params, $q, $q, $q, $q, $q, $q);
    }

    $company = isset($filters['company']) ? (int) $filters['company'] : 0;
    if ($company > 0) {
        $where[] = 'ch.company_id = ?';
        $params[] = $company;
    }

    $project = isset($filters['project']) ? (int) $filters['project'] : 0;
    if ($project > 0) {
        $where[] = 'ch.project_id = ?';
        $params[] = $project;
    }

    $platform = (string) ($filters['platform'] ?? '');
    if (in_array($platform, platform_keys(), true)) {
        $where[] = 'ch.platform = ?';
        $params[] = $platform;
    }

    if (!empty($filters['favorite'])) {
        $where[] = 'ch.is_favorite = 1';
    }

    $scopeClause = scope_ids_clause('ch.company_id', $companyIds, $params) . scope_ids_clause('ch.id', $chatIds, $params);
    if ($scopeClause !== '') {
        $where[] = substr($scopeClause, 5);
    }

    return [implode(' AND ', $where), $params];
}

/** @return array<int,array<string,mixed>> */
function get_chats(array $filters, int $ownerId, ?array $scope = null): array
{
    [$whereSql, $params] = build_chat_where($filters, $ownerId, $scope);

    $sorts = [
        'custom' => 'ch.sort_order ASC, ch.id ASC',
        'newest' => 'ch.created_at DESC, ch.id DESC',
        'oldest' => 'ch.created_at ASC, ch.id ASC',
        'name' => 'ch.name ASC, ch.id ASC',
        'company' => 'co.name ASC, ch.is_favorite DESC, ch.name ASC',
    ];
    $sortKey = (string) ($filters['sort'] ?? 'custom');
    $orderBy = $sorts[$sortKey] ?? $sorts['custom'];

    $sql = "SELECT ch.*, co.name AS company_name, co.icon AS company_icon, co.color AS company_color, co.logo_path AS company_logo_path, p.name AS project_name
            FROM chats ch
            INNER JOIN companies co ON co.id = ch.company_id
            LEFT JOIN projects p ON p.id = ch.project_id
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

function count_chats(array $filters, int $ownerId, ?array $scope = null): int
{
    [$whereSql, $params] = build_chat_where($filters, $ownerId, $scope);

    $sql = "SELECT COUNT(*)
            FROM chats ch
            INNER JOIN companies co ON co.id = ch.company_id
            LEFT JOIN projects p ON p.id = ch.project_id
            WHERE {$whereSql}";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function get_chat_row(int $id, int $ownerId, ?array $scope = null): ?array
{
    $companyIds = scope_list($scope, 'companies');
    $chatIds = scope_list($scope, 'chats');

    $params = [$id, $ownerId];
    $sql = "SELECT ch.*, co.name AS company_name, co.icon AS company_icon, co.color AS company_color, co.logo_path AS company_logo_path, p.name AS project_name
         FROM chats ch
         INNER JOIN companies co ON co.id = ch.company_id
         LEFT JOIN projects p ON p.id = ch.project_id
         WHERE ch.id = ? AND co.user_id = ?";
    $sql .= scope_ids_clause('ch.company_id', $companyIds, $params);
    $sql .= scope_ids_clause('ch.id', $chatIds, $params);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_company_row(int $id, int $ownerId, ?array $scope = null): ?array
{
    $companyIds = scope_list($scope, 'companies');
    $chatIds = scope_list($scope, 'chats');

    $params = [];
    $chatJoin = scope_ids_clause('ch.id', $chatIds, $params);
    $sql = "SELECT co.*,
                COUNT(ch.id) AS chat_count,
                COALESCE(SUM(ch.is_favorite = 1), 0) AS favorite_count
         FROM companies co
         LEFT JOIN chats ch ON ch.company_id = co.id" . $chatJoin . "
         WHERE co.id = ? AND co.user_id = ?";
    array_push($params, $id, $ownerId);
    $sql .= scope_ids_clause('co.id', $companyIds, $params);
    $sql .= " GROUP BY co.id";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['chat_count'] = (int) $row['chat_count'];
    $row['favorite_count'] = (int) $row['favorite_count'];
    return $row;
}

/** All chats grouped by company id, favourites first. Used by company cards. */
function get_chats_grouped_by_company(int $ownerId, ?array $scope = null): array
{
    $companyIds = scope_list($scope, 'companies');
    $chatIds = scope_list($scope, 'chats');

    $params = [$ownerId];
    $sql = "SELECT ch.*, co.name AS company_name, co.icon AS company_icon, co.color AS company_color, co.logo_path AS company_logo_path, p.name AS project_name
         FROM chats ch
         INNER JOIN companies co ON co.id = ch.company_id
         LEFT JOIN projects p ON p.id = ch.project_id
         WHERE co.user_id = ?";
    $sql .= scope_ids_clause('co.id', $companyIds, $params);
    $sql .= scope_ids_clause('ch.id', $chatIds, $params);
    $sql .= " ORDER BY ch.sort_order ASC, ch.id ASC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $grouped = [];
    foreach ($rows as $row) {
        $grouped[(int) $row['company_id']][] = $row;
    }
    return $grouped;
}

function get_company_options(int $ownerId, ?array $scope = null): array
{
    $companyIds = scope_list($scope, 'companies');
    $params = [$ownerId];
    $sql = 'SELECT co.id, co.name, co.icon, co.color, co.logo_path FROM companies co WHERE co.user_id = ?';
    $sql .= scope_ids_clause('co.id', $companyIds, $params);
    $sql .= ' ORDER BY co.sort_order ASC, co.name ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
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

/** All client (manager) accounts with search, newest first. */
function get_clients(string $search = ''): array
{
    $sql = "SELECT u.*,
                   (SELECT COUNT(*) FROM companies co WHERE co.user_id = u.id) AS company_count,
                   (SELECT COUNT(*) FROM chats ch INNER JOIN companies co ON co.id = ch.company_id WHERE co.user_id = u.id) AS chat_count
            FROM users u
            WHERE u.role = 'manager'";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (LOCATE(?, u.display_name) > 0 OR LOCATE(?, u.username) > 0 OR LOCATE(?, COALESCE(u.email, '')) > 0)";
        $params = [$search, $search, $search];
    }
    $sql .= ' ORDER BY u.created_at DESC, u.id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** @return array{total:int,active:int,trial:int,suspended:int,expired:int,blocked:int} */
function get_client_stats(): array
{
    $rows = db()->query("SELECT plan, subscription_status, subscription_ends_at FROM users WHERE role = 'manager'")->fetchAll();
    $stats = ['total' => 0, 'active' => 0, 'trial' => 0, 'suspended' => 0, 'expired' => 0, 'blocked' => 0];
    foreach ($rows as $row) {
        $status = subscription_effective_status($row);
        $stats['total']++;
        $stats[$status]++;
        if ($status === 'suspended' || $status === 'expired') {
            $stats['blocked']++;
        }
    }
    return $stats;
}

/* --------------------------------------------------------------------------
 * Team members (owned by a client account)
 * ------------------------------------------------------------------------ */

/** @return array<int,int> */
function get_member_company_ids(int $memberId): array
{
    $stmt = db()->prepare('SELECT company_id FROM team_member_companies WHERE member_id = ? ORDER BY company_id ASC');
    $stmt->execute([$memberId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** @return array<int,int> */
function get_member_project_ids(int $memberId): array
{
    $stmt = db()->prepare('SELECT project_id FROM team_member_projects WHERE member_id = ? ORDER BY project_id ASC');
    $stmt->execute([$memberId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** @return array<int,int> */
function get_member_chat_ids(int $memberId): array
{
    $stmt = db()->prepare('SELECT chat_id FROM team_member_chats WHERE member_id = ? ORDER BY chat_id ASC');
    $stmt->execute([$memberId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Workspace scope for a team member: ticked companies, projects and chats,
 * restricted to items that still belong to the ticked companies. Projects
 * holding at least one ticked chat are included so partial projects stay open.
 *
 * @return array{companies:array<int,int>,projects:array<int,int>,chats:array<int,int>}
 */
function get_member_workspace_scope(int $memberId): array
{
    $companies = get_member_company_ids($memberId);
    if (!$companies) {
        return ['companies' => [], 'projects' => [], 'chats' => []];
    }
    $cMarks = implode(',', array_fill(0, count($companies), '?'));
    $params = array_merge([$memberId], $companies);

    $pStmt = db()->prepare(
        "SELECT tp.project_id FROM team_member_projects tp
         INNER JOIN projects p ON p.id = tp.project_id
         WHERE tp.member_id = ? AND p.company_id IN ($cMarks)"
    );
    $pStmt->execute($params);
    $projects = array_map('intval', $pStmt->fetchAll(PDO::FETCH_COLUMN));

    $chStmt = db()->prepare(
        "SELECT tc.chat_id FROM team_member_chats tc
         INNER JOIN chats ch ON ch.id = tc.chat_id
         WHERE tc.member_id = ? AND ch.company_id IN ($cMarks)"
    );
    $chStmt->execute($params);
    $chats = array_map('intval', $chStmt->fetchAll(PDO::FETCH_COLUMN));

    if ($chats) {
        $chMarks = implode(',', array_fill(0, count($chats), '?'));
        $wStmt = db()->prepare(
            "SELECT DISTINCT ch.project_id FROM chats ch
             WHERE ch.id IN ($chMarks) AND ch.project_id IS NOT NULL AND ch.company_id IN ($cMarks)"
        );
        $wStmt->execute(array_merge($chats, $companies));
        foreach ($wStmt->fetchAll(PDO::FETCH_COLUMN) as $pid) {
            $projects[] = (int) $pid;
        }
        $projects = array_values(array_unique($projects));
    }
    sort($projects);

    return ['companies' => $companies, 'projects' => $projects, 'chats' => $chats];
}

/**
 * Projects and chats grouped by company id, for the team access picker.
 *
 * @return array{projects:array<int,array<int,array{id:int,name:string}>>,chats:array<int,array<int,array{id:int,project_id:int,name:string}>>}
 */
function get_company_access_tree(int $ownerId): array
{
    $projects = [];
    $stmt = db()->prepare(
        'SELECT p.id, p.company_id, p.name
         FROM projects p
         INNER JOIN companies co ON co.id = p.company_id
         WHERE co.user_id = ?
         ORDER BY co.sort_order ASC, co.name ASC, p.sort_order ASC, p.name ASC'
    );
    $stmt->execute([$ownerId]);
    foreach ($stmt->fetchAll() as $row) {
        $projects[(int) $row['company_id']][] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
        ];
    }

    $chats = [];
    $stmt = db()->prepare(
        'SELECT ch.id, ch.company_id, ch.project_id, ch.name
         FROM chats ch
         INNER JOIN companies co ON co.id = ch.company_id
         WHERE co.user_id = ?
         ORDER BY co.sort_order ASC, co.name ASC, ch.sort_order ASC, ch.id ASC'
    );
    $stmt->execute([$ownerId]);
    foreach ($stmt->fetchAll() as $row) {
        $chats[(int) $row['company_id']][] = [
            'id' => (int) $row['id'],
            'project_id' => $row['project_id'] !== null ? (int) $row['project_id'] : 0,
            'name' => (string) $row['name'],
        ];
    }

    return ['projects' => $projects, 'chats' => $chats];
}

/** @return array<int,array<string,mixed>> */
function get_team_members(int $ownerId): array
{
    $stmt = db()->prepare(
        "SELECT u.*, (SELECT COUNT(*) FROM team_member_companies tmc WHERE tmc.member_id = u.id) AS company_count
         FROM users u
         WHERE u.role = 'member' AND u.owner_id = ?
         ORDER BY u.created_at DESC, u.id DESC"
    );
    $stmt->execute([$ownerId]);
    return $stmt->fetchAll();
}

function get_member_row(int $id, int $ownerId): ?array
{
    $stmt = db()->prepare(
        "SELECT u.*, (SELECT COUNT(*) FROM team_member_companies tmc WHERE tmc.member_id = u.id) AS company_count
         FROM users u
         WHERE u.id = ? AND u.role = 'member' AND u.owner_id = ?
         LIMIT 1"
    );
    $stmt->execute([$id, $ownerId]);
    $row = $stmt->fetch();
    return $row ?: null;
}
