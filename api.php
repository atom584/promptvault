<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function api_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_error(string $message, int $status = 400, array $errors = []): never
{
    $payload = ['ok' => false, 'error' => $message];
    if ($errors) {
        $payload['errors'] = $errors;
    }
    api_response($payload, $status);
}

function api_require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        api_error('Method not allowed.', 405);
    }
}

function api_input(): array
{
    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains(strtolower($contentType), 'application/json')) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}

function api_require_admin(array $user): void
{
    if (($user['role'] ?? '') !== 'admin') {
        api_error('Administrator access is required.', 403);
    }
}

function api_require_client(array $user): void
{
    if (!in_array(($user['role'] ?? ''), ['manager', 'member'], true)) {
        api_error('Client workspace access only. Sign in with a client account to manage companies, projects and chats.', 403);
    }
}

function api_require_permission(array $workspace, string $permission): void
{
    if (empty($workspace['is_member'])) {
        return;
    }
    $allowed = $permission === 'chats.manage' ? !empty($workspace['can_manage_chats']) : !empty($workspace['can_manage_companies']);
    if (!$allowed) {
        api_error(
            $permission === 'chats.manage'
                ? 'You do not have permission to manage chats. Ask your workspace owner for access.'
                : 'You do not have permission to manage companies and projects. Ask your workspace owner for access.',
            403
        );
    }
}

function api_require_team_owner(array $user): void
{
    if (($user['role'] ?? '') !== 'manager') {
        api_error('Only the workspace owner can manage team members.', 403);
    }
}

function delete_logo_file(?string $logoPath): void
{
    $logoPath = trim((string) $logoPath);
    if ($logoPath === '' || !preg_match('#^uploads/logos/[A-Za-z0-9._-]+$#', $logoPath) || str_contains($logoPath, '..')) {
        return;
    }
    $full = __DIR__ . '/' . $logoPath;
    if (is_file($full)) {
        @unlink($full);
    }
}

$user = current_user();
if (!$user) {
    api_error('Your session has expired. Please sign in again.', 401);
}
$workspace = workspace_context($user);
if (($user['role'] ?? '') !== 'admin' && subscription_block_reason(workspace_owner($user)) !== null) {
    api_error('Your subscription is suspended or expired. Please contact the administrator.', 403);
}

$action = (string) ($_GET['action'] ?? '');
$ownerId = (int) $workspace['owner_id'];
$allowedCompanyIds = $workspace['company_ids'];
$workspaceScope = $workspace['scope'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!verify_csrf(is_string($token) ? $token : null)) {
        api_error('Your security token expired. Please refresh the page and try again.', 403);
    }
}

try {
    switch ($action) {
        /* ----------------------------- Read ----------------------------- */
        case 'chats.search': {
            api_require_client($user);
            $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
            $filters = ['sort' => 'newest', 'limit' => $q === '' ? 6 : 8];
            if ($q !== '') {
                $filters['q'] = $q;
            }
            $rows = get_chats($filters, $ownerId, $workspaceScope);
            api_response([
                'ok' => true,
                'query' => $q,
                'items' => array_map('present_chat', $rows),
            ]);
        }

        case 'chat.get': {
            api_require_client($user);
            $id = (int) ($_GET['id'] ?? 0);
            $row = $id > 0 ? get_chat_row($id, $ownerId, $workspaceScope) : null;
            if (!$row) {
                api_error('Chat link not found.', 404);
            }
            api_response(['ok' => true, 'chat' => present_chat($row)]);
        }

        case 'company.get': {
            api_require_client($user);
            $id = (int) ($_GET['id'] ?? 0);
            $row = $id > 0 ? get_company_row($id, $ownerId, $workspaceScope) : null;
            if (!$row) {
                api_error('Company not found.', 404);
            }
            api_response(['ok' => true, 'company' => present_company($row)]);
        }

        case 'project.get': {
            api_require_client($user);
            $id = (int) ($_GET['id'] ?? 0);
            $row = $id > 0 ? get_project_row($id, $ownerId, $workspaceScope) : null;
            if (!$row) {
                api_error('Project not found.', 404);
            }
            api_response(['ok' => true, 'project' => present_project($row)]);
        }

        /* ---------------------------- Companies -------------------------- */
        case 'company.save': {
            api_require_client($user);
            api_require_permission($workspace, 'companies.manage');
            api_require_post();
            $input = api_input();
            $pdo = db();
            $id = (int) ($input['id'] ?? 0);
            $existing = null;

            if ($id > 0) {
                $existing = get_company_row($id, $ownerId, $workspaceScope);
                if (!$existing) {
                    api_error('Company not found.', 404);
                }
            }

            $errors = [];

            $rawName = trim(preg_replace('/\s+/u', ' ', (string) ($input['name'] ?? '')) ?? '');
            if ($rawName === '') {
                $errors['name'] = 'Company name is required.';
            } elseif (mb_strlen($rawName) > 150) {
                $errors['name'] = 'Company name must be 150 characters or fewer.';
            } else {
                $dup = $pdo->prepare('SELECT id FROM companies WHERE user_id = ? AND name = ? AND id <> ? LIMIT 1');
                $dup->execute([$ownerId, $rawName, $id]);
                if ($dup->fetchColumn()) {
                    $errors['name'] = 'A company with this name already exists.';
                }
            }
            $name = $rawName;

            $description = clean_multiline($input['description'] ?? '', 600);
            if (mb_strlen($description) > 500) {
                $errors['description'] = 'Description must be 500 characters or fewer.';
            }
            if ($description === '') {
                $description = null;
            }

            $icon = (string) ($input['icon'] ?? 'building-2');
            if (!array_key_exists($icon, company_icons())) {
                $icon = 'building-2';
            }
            $color = (string) ($input['color'] ?? 'blue');
            if (!array_key_exists($color, company_colors())) {
                $color = 'blue';
            }

            $removeLogo = to_bool($input['remove_logo'] ?? false);
            $maxBytes = (int) app_config('max_upload_bytes', 2 * 1024 * 1024);
            $maxLabel = round($maxBytes / 1048576, 1) . ' MB';
            $newLogoName = null;
            $uploadTmp = null;

            $file = $_FILES['logo'] ?? null;
            $hasUpload = is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

            if ($hasUpload) {
                $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
                if (in_array($errorCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                    $errors['logo'] = 'The image is larger than the server upload limit (max ' . $maxLabel . ').';
                } elseif ($errorCode !== UPLOAD_ERR_OK) {
                    $errors['logo'] = 'Logo upload failed. Please try again.';
                } elseif ((int) $file['size'] > $maxBytes) {
                    $errors['logo'] = 'Logo must be ' . $maxLabel . ' or smaller.';
                } else {
                    $tmp = (string) $file['tmp_name'];
                    $info = @getimagesize($tmp);
                    $typeMap = [
                        IMAGETYPE_JPEG => ['ext' => 'jpg', 'mime' => 'image/jpeg'],
                        IMAGETYPE_PNG => ['ext' => 'png', 'mime' => 'image/png'],
                        IMAGETYPE_WEBP => ['ext' => 'webp', 'mime' => 'image/webp'],
                        IMAGETYPE_GIF => ['ext' => 'gif', 'mime' => 'image/gif'],
                    ];
                    if (!is_uploaded_file($tmp)) {
                        $errors['logo'] = 'Logo upload failed. Please try again.';
                    } elseif (!$info || !isset($typeMap[$info[2]])) {
                        $errors['logo'] = 'Please upload a valid PNG, JPG, WEBP or GIF image.';
                    } elseif ($info[0] > 5000 || $info[1] > 5000) {
                        $errors['logo'] = 'Image dimensions are too large (max 5000 × 5000 px).';
                    } else {
                        $detectedMime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                        if ($detectedMime !== $typeMap[$info[2]]['mime']) {
                            $errors['logo'] = 'The image file does not match its content type.';
                        } else {
                            $newLogoName = bin2hex(random_bytes(16)) . '.' . $typeMap[$info[2]]['ext'];
                            $uploadTmp = $tmp;
                        }
                    }
                }
            }

            if ($errors) {
                api_error('Please fix the highlighted fields and try again.', 422, $errors);
            }

            $newLogoPath = null;
            if ($newLogoName !== null && $uploadTmp !== null) {
                $dir = __DIR__ . '/uploads/logos';
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                    api_error('Upload folder is not writable.', 500);
                }
                $destination = $dir . '/' . $newLogoName;
                if (!move_uploaded_file($uploadTmp, $destination)) {
                    api_error('Could not save the uploaded logo.', 500);
                }
                $newLogoPath = 'uploads/logos/' . $newLogoName;
            }

            $oldLogo = $existing['logo_path'] ?? null;
            $logoToStore = $oldLogo;
            if ($newLogoPath !== null) {
                $logoToStore = $newLogoPath;
            } elseif ($removeLogo) {
                $logoToStore = null;
            }

            try {
                $pdo->beginTransaction();
                if ($existing) {
                    $stmt = $pdo->prepare(
                        'UPDATE companies SET name = ?, description = ?, icon = ?, color = ?, logo_path = ? WHERE id = ?'
                    );
                    $stmt->execute([$name, $description, $icon, $color, $logoToStore, $id]);
                    $message = 'Company updated successfully.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO companies (user_id, name, description, icon, color, logo_path) VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$ownerId, $name, $description, $icon, $color, $logoToStore]);
                    $id = (int) $pdo->lastInsertId();
                    $message = 'Company added successfully.';
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($newLogoPath !== null) {
                    delete_logo_file($newLogoPath);
                }
                throw $e;
            }

            if ($oldLogo && $oldLogo !== $logoToStore) {
                delete_logo_file($oldLogo);
            }

            $saved = get_company_row($id, $ownerId);
            api_response(['ok' => true, 'message' => $message, 'company' => present_company($saved ?? [])]);
        }

        case 'company.delete': {
            api_require_client($user);
            api_require_permission($workspace, 'companies.manage');
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $company = $id > 0 ? get_company_row($id, $ownerId, $workspaceScope) : null;
            if (!$company) {
                api_error('Company not found.', 404);
            }
            $stmt = db()->prepare('DELETE FROM companies WHERE id = ?');
            $stmt->execute([$id]);
            delete_logo_file($company['logo_path'] ?? null);

            $count = (int) $company['chat_count'];
            api_response([
                'ok' => true,
                'message' => '“' . $company['name'] . '” and ' . $count . ' saved ' . ($count === 1 ? 'chat' : 'chats') . ' deleted.',
            ]);
        }

        case 'company.reorder': {
            api_require_client($user);
            api_require_permission($workspace, 'companies.manage');
            api_require_post();
            $input = api_input();
            $raw = $input['ids'] ?? [];
            if (is_string($raw)) {
                $raw = explode(',', $raw);
            }
            if (!is_array($raw)) {
                api_error('Invalid order payload.');
            }
            $ids = [];
            foreach ($raw as $value) {
                $cid = (int) $value;
                if ($cid > 0 && !in_array($cid, $ids, true)) {
                    $ids[] = $cid;
                }
            }

            $pdo = db();
            $existingSql = 'SELECT id FROM companies WHERE user_id = ?';
            if ($allowedCompanyIds !== null) {
                $existingSql .= $allowedCompanyIds
                    ? ' AND id IN (' . implode(',', array_map('intval', $allowedCompanyIds)) . ')'
                    : ' AND 1 = 0';
            }
            $existingStmt = $pdo->prepare($existingSql);
            $existingStmt->execute([$ownerId]);
            $existing = array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN));
            $ordered = array_values(array_intersect($ids, $existing));
            if (count($ordered) !== count($existing)) {
                api_error('Company list is out of date. Refresh the page and try again.', 409);
            }

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('UPDATE companies SET sort_order = ? WHERE id = ?');
                foreach ($ordered as $index => $cid) {
                    $stmt->execute([$index + 1, $cid]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            api_response(['ok' => true, 'message' => 'Company order saved.']);
        }

        /* ---------------------------- Projects --------------------------- */
        case 'project.save': {
            api_require_client($user);
            api_require_permission($workspace, 'companies.manage');
            api_require_post();
            $input = api_input();
            $pdo = db();
            $id = (int) ($input['id'] ?? 0);
            $existing = null;

            if ($id > 0) {
                $existing = get_project_row($id, $ownerId, $workspaceScope);
                if (!$existing) {
                    api_error('Project not found.', 404);
                }
            }

            $errors = [];

            $companyId = (int) ($input['company_id'] ?? 0);
            $companyStmt = $pdo->prepare('SELECT id FROM companies WHERE id = ? AND user_id = ?');
            $companyStmt->execute([$companyId, $ownerId]);
            if (!$companyStmt->fetchColumn() || ($allowedCompanyIds !== null && !in_array($companyId, $allowedCompanyIds, true))) {
                $errors['company_id'] = 'Choose a company for this project.';
            }

            $rawName = trim(preg_replace('/\s+/u', ' ', (string) ($input['name'] ?? '')) ?? '');
            if ($rawName === '') {
                $errors['name'] = 'Project name is required.';
            } elseif (mb_strlen($rawName) > 150) {
                $errors['name'] = 'Project name must be 150 characters or fewer.';
            } elseif (!isset($errors['company_id'])) {
                $dup = $pdo->prepare('SELECT id FROM projects WHERE company_id = ? AND name = ? AND id <> ? LIMIT 1');
                $dup->execute([$companyId, $rawName, $id]);
                if ($dup->fetchColumn()) {
                    $errors['name'] = 'This company already has a project with that name.';
                }
            }

            if ($errors) {
                api_error('Please fix the highlighted fields and try again.', 422, $errors);
            }

            $pdo->beginTransaction();
            try {
                if ($existing) {
                    $stmt = $pdo->prepare('UPDATE projects SET company_id = ?, name = ? WHERE id = ?');
                    $stmt->execute([$companyId, $rawName, $id]);
                    if ((int) $existing['company_id'] !== $companyId) {
                        $pdo->prepare('UPDATE chats SET company_id = ? WHERE project_id = ?')->execute([$companyId, $id]);
                    }
                    $message = 'Project updated successfully.';
                } else {
                    $nextStmt = $pdo->prepare(
                        'SELECT COALESCE(MAX(p.sort_order), 0) FROM projects p INNER JOIN companies co ON co.id = p.company_id WHERE co.user_id = ?'
                    );
                    $nextStmt->execute([$ownerId]);
                    $nextOrder = (int) $nextStmt->fetchColumn() + 1;
                    $stmt = $pdo->prepare('INSERT INTO projects (company_id, name, sort_order) VALUES (?, ?, ?)');
                    $stmt->execute([$companyId, $rawName, $nextOrder]);
                    $id = (int) $pdo->lastInsertId();
                    if ($workspaceScope !== null) {
                        $pdo->prepare('INSERT IGNORE INTO team_member_projects (member_id, project_id) VALUES (?, ?)')
                            ->execute([(int) $user['id'], $id]);
                    }
                    $message = 'Project added successfully.';
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            $saved = get_project_row($id, $ownerId);
            api_response(['ok' => true, 'message' => $message, 'project' => present_project($saved ?? [])]);
        }

        case 'project.delete': {
            api_require_client($user);
            api_require_permission($workspace, 'companies.manage');
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $project = $id > 0 ? get_project_row($id, $ownerId, $workspaceScope) : null;
            if (!$project) {
                api_error('Project not found.', 404);
            }
            $count = (int) $project['chat_count'];
            $stmt = db()->prepare('DELETE FROM projects WHERE id = ?');
            $stmt->execute([$id]);

            $message = '“' . $project['name'] . '” project deleted.';
            if ($count > 0) {
                $message .= ' ' . $count . ' ' . ($count === 1 ? 'chat is' : 'chats are')
                    . ' still saved under “' . $project['company_name'] . '”.';
            }
            api_response(['ok' => true, 'message' => $message]);
        }

        /* ------------------------------ Chats ---------------------------- */
        case 'chat.save': {
            api_require_client($user);
            api_require_permission($workspace, 'chats.manage');
            api_require_post();
            $input = api_input();
            $pdo = db();
            $id = (int) ($input['id'] ?? 0);
            $existing = null;

            if ($id > 0) {
                $existing = get_chat_row($id, $ownerId, $workspaceScope);
                if (!$existing) {
                    api_error('Chat link not found.', 404);
                }
            }

            $errors = [];

            $companyId = (int) ($input['company_id'] ?? 0);
            $companyStmt = $pdo->prepare('SELECT id FROM companies WHERE id = ? AND user_id = ?');
            $companyStmt->execute([$companyId, $ownerId]);
            if (!$companyStmt->fetchColumn() || ($allowedCompanyIds !== null && !in_array($companyId, $allowedCompanyIds, true))) {
                $errors['company_id'] = 'Choose a company for this chat.';
            }

            $projectId = (int) ($input['project_id'] ?? 0);
            if ($projectId <= 0) {
                $errors['project_id'] = 'Choose a project for this chat.';
            } elseif (!isset($errors['company_id'])) {
                $projectStmt = $pdo->prepare(
                    'SELECT p.id FROM projects p INNER JOIN companies co ON co.id = p.company_id WHERE p.id = ? AND p.company_id = ? AND co.user_id = ?'
                );
                $projectStmt->execute([$projectId, $companyId, $ownerId]);
                if (!$projectStmt->fetchColumn()) {
                    $errors['project_id'] = 'Choose a project that belongs to this company.';
                } elseif ($workspaceScope !== null && !in_array($projectId, $workspaceScope['projects'], true)) {
                    $errors['project_id'] = 'Choose a project you have permission to use.';
                }
            }

            $rawName = trim(preg_replace('/\s+/u', ' ', (string) ($input['name'] ?? '')) ?? '');
            if ($rawName === '') {
                $errors['name'] = 'Chat name is required.';
            } elseif (mb_strlen($rawName) > 160) {
                $errors['name'] = 'Chat name must be 160 characters or fewer.';
            }
            $name = $rawName;

            $platform = (string) ($input['platform'] ?? 'chatgpt');
            if (!in_array($platform, platform_keys(), true)) {
                $errors['platform'] = 'Choose ChatGPT, Gemini or Custom.';
                $platform = 'chatgpt';
            }

            $rawCustom = trim(preg_replace('/\s+/u', ' ', (string) ($input['custom_platform'] ?? '')) ?? '');
            if ($platform === 'custom' && mb_strlen($rawCustom) > 60) {
                $errors['custom_platform'] = 'Platform name must be 60 characters or fewer.';
            }
            $customPlatform = $platform === 'custom' && $rawCustom !== '' ? $rawCustom : null;

            $rawUrl = trim((string) ($input['url'] ?? ''));
            $url = normalize_url($rawUrl);
            if ($rawUrl === '') {
                $errors['url'] = 'Chat URL is required.';
            } elseif ($url === null) {
                $errors['url'] = 'Enter a valid link starting with http:// or https://.';
            }

            $description = clean_multiline($input['description'] ?? '', 600);
            if (mb_strlen($description) > 500) {
                $errors['description'] = 'Description must be 500 characters or fewer.';
            }
            if ($description === '') {
                $description = null;
            }

            $isFavorite = to_bool($input['is_favorite'] ?? false) ? 1 : 0;

            if ($errors) {
                api_error('Please fix the highlighted fields and try again.', 422, $errors);
            }

            if ($existing) {
                $stmt = $pdo->prepare(
                    'UPDATE chats
                     SET company_id = ?, project_id = ?, name = ?, platform = ?, custom_platform = ?, url = ?, description = ?, is_favorite = ?
                     WHERE id = ?'
                );
                $stmt->execute([$companyId, $projectId, $name, $platform, $customPlatform, $url, $description, $isFavorite, $id]);
                $message = 'Chat link updated successfully.';
            } else {
                $nextStmt = $pdo->prepare(
                    'SELECT COALESCE(MIN(ch.sort_order), 1) FROM chats ch INNER JOIN companies co ON co.id = ch.company_id WHERE co.user_id = ?'
                );
                $nextStmt->execute([$ownerId]);
                $nextOrder = (int) $nextStmt->fetchColumn() - 1;
                $stmt = $pdo->prepare(
                    'INSERT INTO chats (company_id, project_id, name, platform, custom_platform, url, description, is_favorite, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$companyId, $projectId, $name, $platform, $customPlatform, $url, $description, $isFavorite, $nextOrder]);
                $id = (int) $pdo->lastInsertId();
                if ($workspaceScope !== null) {
                    $pdo->prepare('INSERT IGNORE INTO team_member_chats (member_id, chat_id) VALUES (?, ?)')
                        ->execute([(int) $user['id'], $id]);
                }
                $message = 'Chat link added successfully.';
            }

            $saved = get_chat_row($id, $ownerId);
            api_response(['ok' => true, 'message' => $message, 'chat' => present_chat($saved ?? [])]);
        }

        case 'chat.delete': {
            api_require_client($user);
            api_require_permission($workspace, 'chats.manage');
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $chat = $id > 0 ? get_chat_row($id, $ownerId, $workspaceScope) : null;
            if (!$chat) {
                api_error('Chat link not found.', 404);
            }
            $stmt = db()->prepare('DELETE FROM chats WHERE id = ?');
            $stmt->execute([$id]);
            api_response(['ok' => true, 'message' => '“' . $chat['name'] . '” was deleted.']);
        }

        case 'chat.reorder': {
            api_require_client($user);
            api_require_permission($workspace, 'chats.manage');
            api_require_post();
            $input = api_input();
            $raw = $input['ids'] ?? [];
            if (is_string($raw)) {
                $raw = explode(',', $raw);
            }
            if (!is_array($raw)) {
                api_error('Invalid order payload.');
            }
            $ids = [];
            foreach ($raw as $value) {
                $cid = (int) $value;
                if ($cid > 0 && !in_array($cid, $ids, true)) {
                    $ids[] = $cid;
                }
            }
            if (!$ids) {
                api_error('Invalid order payload.');
            }

            $pdo = db();
            $existingSql = 'SELECT ch.id, ch.sort_order FROM chats ch INNER JOIN companies co ON co.id = ch.company_id WHERE co.user_id = ?';
            if ($allowedCompanyIds !== null) {
                $existingSql .= $allowedCompanyIds
                    ? ' AND ch.company_id IN (' . implode(',', array_map('intval', $allowedCompanyIds)) . ')'
                    : ' AND 1 = 0';
            }
            $existingParams = [$ownerId];
            $existingSql .= scope_ids_clause('ch.id', scope_list($workspaceScope, 'chats'), $existingParams);
            $existingStmt = $pdo->prepare($existingSql);
            $existingStmt->execute($existingParams);
            $existing = [];
            foreach ($existingStmt->fetchAll() as $row) {
                $existing[(int) $row['id']] = (int) $row['sort_order'];
            }
            if (count(array_diff($ids, array_keys($existing))) > 0) {
                api_error('Chat list is out of date. Refresh the page and try again.', 409);
            }

            // Reuse the sort_order slots these chats already occupy so hidden/filtered chats keep their place.
            $slots = array_map(static fn(int $cid): int => $existing[$cid], $ids);
            sort($slots, SORT_NUMERIC);

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('UPDATE chats SET sort_order = ? WHERE id = ?');
                foreach ($ids as $index => $cid) {
                    $stmt->execute([$slots[$index], $cid]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            api_response(['ok' => true, 'message' => 'Chat order saved.']);
        }

        case 'chat.toggle_favorite': {
            api_require_client($user);
            api_require_permission($workspace, 'chats.manage');
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $chat = $id > 0 ? get_chat_row($id, $ownerId, $workspaceScope) : null;
            if (!$chat) {
                api_error('Chat link not found.', 404);
            }
            $newValue = (int) $chat['is_favorite'] === 1 ? 0 : 1;
            $stmt = db()->prepare('UPDATE chats SET is_favorite = ? WHERE id = ?');
            $stmt->execute([$newValue, $id]);

            api_response([
                'ok' => true,
                'is_favorite' => $newValue === 1,
                'message' => $newValue === 1 ? 'Added to favorites.' : 'Removed from favorites.',
            ]);
        }

        /* ------------------------------ Clients -------------------------- */
        case 'client.get': {
            api_require_admin($user);
            $id = (int) ($_GET['id'] ?? 0);
            $row = $id > 0 ? find_user_by_id($id) : null;
            if (!$row || (string) $row['role'] !== 'manager') {
                api_error('Client not found.', 404);
            }
            api_response(['ok' => true, 'client' => present_client($row)]);
        }

        case 'client.save': {
            api_require_admin($user);
            api_require_post();
            $input = api_input();
            $pdo = db();
            $errors = [];
            $id = (int) ($input['id'] ?? 0);
            $existing = null;
            if ($id > 0) {
                $existing = find_user_by_id($id);
                if (!$existing || (string) $existing['role'] !== 'manager') {
                    api_error('Client not found.', 404);
                }
            }

            $displayName = trim((string) preg_replace('/\s+/u', ' ', (string) ($input['display_name'] ?? '')) ?? '');
            if ($displayName === '') {
                $errors['display_name'] = 'Display name is required.';
            } elseif (mb_strlen($displayName) > 100) {
                $errors['display_name'] = 'Display name must be 100 characters or fewer.';
            }

            $username = trim((string) ($input['username'] ?? ''));
            if ($username === '') {
                $errors['username'] = 'Username is required.';
            } elseif (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) {
                $errors['username'] = 'Use 3–30 letters, numbers, dots, dashes or underscores.';
            } else {
                $dup = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
                $dup->execute([$username, $id]);
                if ($dup->fetchColumn()) {
                    $errors['username'] = 'That username is already taken.';
                }
            }

            $email = trim((string) ($input['email'] ?? ''));
            if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) {
                $errors['email'] = 'Enter a valid email address (max 190 characters).';
            }

            $password = (string) ($input['password'] ?? '');
            if (!$existing && $password === '') {
                $errors['password'] = 'Password is required for a new client.';
            } elseif ($password !== '' && (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password))) {
                $errors['password'] = 'Password needs 8–72 characters with at least one letter and one number.';
            }

            $plans = subscription_plans();
            $plan = (string) ($input['plan'] ?? 'starter');
            if (!array_key_exists($plan, $plans)) {
                $errors['plan'] = 'Choose a valid plan.';
            }

            $status = (string) ($input['subscription_status'] ?? 'active');
            if (!array_key_exists($status, subscription_statuses())) {
                $errors['subscription_status'] = 'Choose a valid status.';
            }

            $endsRaw = trim((string) ($input['subscription_ends_at'] ?? ''));
            $endsAt = null;
            if ($endsRaw !== '') {
                $dt = DateTime::createFromFormat('Y-m-d', $endsRaw);
                if (!$dt || $dt->format('Y-m-d') !== $endsRaw) {
                    $errors['subscription_ends_at'] = 'Enter a valid renewal date.';
                } else {
                    $endsAt = $endsRaw;
                }
            }

            if ($errors) {
                api_error('Please fix the highlighted fields and try again.', 422, $errors);
            }

            if ($existing) {
                $sql = 'UPDATE users SET display_name = ?, username = ?, email = ?, plan = ?, subscription_status = ?, subscription_ends_at = ?';
                $params = [$displayName, $username, $email !== '' ? $email : null, $plan, $status, $endsAt];
                if ($password !== '') {
                    $sql .= ', password_hash = ?';
                    $params[] = password_hash($password, PASSWORD_DEFAULT);
                }
                $sql .= ' WHERE id = ?';
                $params[] = $id;
                $pdo->prepare($sql)->execute($params);
                if ($password !== '') {
                    // Sign the client out of remembered sessions after a password reset.
                    $del = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?');
                    $del->execute([$id]);
                }
                $fresh = find_user_by_id($id);
                api_response(['ok' => true, 'message' => 'Client updated successfully.', 'client' => present_client($fresh)]);
            }

            $stmt = $pdo->prepare(
                "INSERT INTO users (username, display_name, email, password_hash, role, plan, subscription_status, subscription_ends_at)
                 VALUES (?, ?, ?, ?, 'manager', ?, ?, ?)"
            );
            $stmt->execute([
                $username,
                $displayName,
                $email !== '' ? $email : null,
                password_hash($password, PASSWORD_DEFAULT),
                $plan,
                $status,
                $endsAt,
            ]);
            $fresh = find_user_by_id((int) $pdo->lastInsertId());
            api_response(['ok' => true, 'message' => 'Client created successfully.', 'client' => present_client($fresh)]);
        }

        case 'client.toggle_status': {
            api_require_admin($user);
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $row = $id > 0 ? find_user_by_id($id) : null;
            if (!$row || (string) $row['role'] !== 'manager') {
                api_error('Client not found.', 404);
            }
            $effective = subscription_effective_status($row);
            if ($effective === 'suspended' || $effective === 'expired') {
                $ends = (string) ($row['subscription_ends_at'] ?? '');
                if ($ends === '' || $ends < date('Y-m-d')) {
                    $ends = date('Y-m-d', time() + 30 * 86400);
                }
                db()->prepare("UPDATE users SET subscription_status = 'active', subscription_ends_at = ? WHERE id = ?")->execute([$ends, $id]);
                api_response(['ok' => true, 'message' => 'Client activated. Renewal date set to ' . format_date($ends, 'M j, Y') . '.']);
            }
            db()->prepare("UPDATE users SET subscription_status = 'suspended' WHERE id = ?")->execute([$id]);
            api_response(['ok' => true, 'message' => 'Client suspended. They can no longer sign in.']);
        }

        case 'client.delete': {
            api_require_admin($user);
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $row = $id > 0 ? find_user_by_id($id) : null;
            if (!$row || (string) $row['role'] !== 'manager') {
                api_error('Client not found.', 404);
            }
            $logosStmt = db()->prepare('SELECT logo_path FROM companies WHERE user_id = ?');
            $logosStmt->execute([$id]);
            $logos = $logosStmt->fetchAll(PDO::FETCH_COLUMN);
            db()->prepare("DELETE FROM users WHERE id = ? AND role = 'manager'")->execute([$id]);
            foreach ($logos as $logo) {
                delete_logo_file((string) $logo);
            }
            api_response(['ok' => true, 'message' => 'Client deleted successfully.']);
        }

        /* --------------------------- Team members ------------------------ */
        case 'member.get': {
            api_require_team_owner($user);
            $id = (int) ($_GET['id'] ?? 0);
            $row = $id > 0 ? get_member_row($id, (int) $user['id']) : null;
            if (!$row) {
                api_error('Team member not found.', 404);
            }
            api_response(['ok' => true, 'member' => present_member($row, get_member_company_ids($id), get_member_project_ids($id), get_member_chat_ids($id))]);
        }

        case 'member.save': {
            api_require_team_owner($user);
            api_require_post();
            $input = api_input();
            $pdo = db();
            $errors = [];
            $id = (int) ($input['id'] ?? 0);
            $existing = null;
            if ($id > 0) {
                $existing = get_member_row($id, (int) $user['id']);
                if (!$existing) {
                    api_error('Team member not found.', 404);
                }
            }

            $displayName = trim((string) preg_replace('/\s+/u', ' ', (string) ($input['display_name'] ?? '')) ?? '');
            if ($displayName === '') {
                $errors['display_name'] = 'Full name is required.';
            } elseif (mb_strlen($displayName) > 100) {
                $errors['display_name'] = 'Full name must be 100 characters or fewer.';
            }

            $username = trim((string) ($input['username'] ?? ''));
            if ($username === '') {
                $errors['username'] = 'Username is required.';
            } elseif (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) {
                $errors['username'] = 'Use 3–30 letters, numbers, dots, dashes or underscores.';
            } else {
                $dup = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
                $dup->execute([$username, $id]);
                if ($dup->fetchColumn()) {
                    $errors['username'] = 'That username is already taken.';
                }
            }

            $email = trim((string) ($input['email'] ?? ''));
            if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) {
                $errors['email'] = 'Enter a valid email address (max 190 characters).';
            }

            $password = (string) ($input['password'] ?? '');
            if (!$existing && $password === '') {
                $errors['password'] = 'Password is required for a new team member.';
            } elseif ($password !== '' && (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password))) {
                $errors['password'] = 'Password needs 8–72 characters with at least one letter and one number.';
            }

            $validPerms = array_keys(team_permissions());
            $rawPerms = $input['permissions'] ?? [];
            if (is_string($rawPerms)) {
                $rawPerms = explode(',', $rawPerms);
            }
            $permissions = [];
            if (is_array($rawPerms)) {
                foreach ($rawPerms as $perm) {
                    $perm = (string) $perm;
                    if (in_array($perm, $validPerms, true) && !in_array($perm, $permissions, true)) {
                        $permissions[] = $perm;
                    }
                }
            }
            sort($permissions);

            $ownedStmt = $pdo->prepare('SELECT id FROM companies WHERE user_id = ?');
            $ownedStmt->execute([(int) $user['id']]);
            $ownedIds = array_map('intval', $ownedStmt->fetchAll(PDO::FETCH_COLUMN));

            $rawCompanies = $input['company_ids'] ?? [];
            if (is_string($rawCompanies)) {
                $rawCompanies = explode(',', $rawCompanies);
            }
            $companyIds = [];
            if (is_array($rawCompanies)) {
                foreach ($rawCompanies as $cid) {
                    $cid = (int) $cid;
                    if ($cid > 0 && !in_array($cid, $companyIds, true)) {
                        $companyIds[] = $cid;
                    }
                }
            }
            if (!$companyIds) {
                $errors['company_ids'] = 'Tick at least one company this member can access.';
            } elseif (array_diff($companyIds, $ownedIds)) {
                $errors['company_ids'] = 'Choose companies from your workspace.';
            } else {
                $companyIds = array_values(array_intersect($ownedIds, $companyIds));
            }

            $pickIds = static function (mixed $raw): array {
                if (is_string($raw)) {
                    $raw = explode(',', $raw);
                }
                $out = [];
                if (is_array($raw)) {
                    foreach ($raw as $value) {
                        $value = (int) $value;
                        if ($value > 0 && !in_array($value, $out, true)) {
                            $out[] = $value;
                        }
                    }
                }
                return $out;
            };

            $ownedProjects = $pdo->prepare(
                'SELECT p.id, p.company_id FROM projects p INNER JOIN companies co ON co.id = p.company_id WHERE co.user_id = ?'
            );
            $ownedProjects->execute([(int) $user['id']]);
            $projectCompany = [];
            foreach ($ownedProjects->fetchAll() as $pr) {
                $projectCompany[(int) $pr['id']] = (int) $pr['company_id'];
            }
            $ownedChats = $pdo->prepare(
                'SELECT ch.id, ch.company_id FROM chats ch INNER JOIN companies co ON co.id = ch.company_id WHERE co.user_id = ?'
            );
            $ownedChats->execute([(int) $user['id']]);
            $chatCompany = [];
            foreach ($ownedChats->fetchAll() as $cr) {
                $chatCompany[(int) $cr['id']] = (int) $cr['company_id'];
            }

            $projectIds = array_values(array_filter(
                $pickIds($input['project_ids'] ?? []),
                static fn(int $pid): bool => isset($projectCompany[$pid]) && in_array($projectCompany[$pid], $companyIds, true)
            ));
            $chatIds = array_values(array_filter(
                $pickIds($input['chat_ids'] ?? []),
                static fn(int $cid): bool => isset($chatCompany[$cid]) && in_array($chatCompany[$cid], $companyIds, true)
            ));

            if ($errors) {
                api_error('Please fix the highlighted fields and try again.', 422, $errors);
            }

            $permsJson = json_encode($permissions);
            $pdo->beginTransaction();
            try {
                if ($existing) {
                    $sql = 'UPDATE users SET display_name = ?, username = ?, email = ?, permissions = ?';
                    $params = [$displayName, $username, $email !== '' ? $email : null, $permsJson];
                    if ($password !== '') {
                        $sql .= ', password_hash = ?';
                        $params[] = password_hash($password, PASSWORD_DEFAULT);
                    }
                    $sql .= ' WHERE id = ?';
                    $params[] = $id;
                    $pdo->prepare($sql)->execute($params);
                    if ($password !== '') {
                        $del = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?');
                        $del->execute([$id]);
                    }
                    $message = 'Team member updated successfully.';
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO users (username, display_name, email, password_hash, role, owner_id, permissions)
                         VALUES (?, ?, ?, ?, 'member', ?, ?)"
                    );
                    $stmt->execute([
                        $username,
                        $displayName,
                        $email !== '' ? $email : null,
                        password_hash($password, PASSWORD_DEFAULT),
                        (int) $user['id'],
                        $permsJson,
                    ]);
                    $id = (int) $pdo->lastInsertId();
                    $message = 'Team member added successfully.';
                }

                $pdo->prepare('DELETE FROM team_member_companies WHERE member_id = ?')->execute([$id]);
                $link = $pdo->prepare('INSERT INTO team_member_companies (member_id, company_id) VALUES (?, ?)');
                foreach ($companyIds as $cid) {
                    $link->execute([$id, $cid]);
                }
                $pdo->prepare('DELETE FROM team_member_projects WHERE member_id = ?')->execute([$id]);
                $linkProject = $pdo->prepare('INSERT INTO team_member_projects (member_id, project_id) VALUES (?, ?)');
                foreach ($projectIds as $pid) {
                    $linkProject->execute([$id, $pid]);
                }
                $pdo->prepare('DELETE FROM team_member_chats WHERE member_id = ?')->execute([$id]);
                $linkChat = $pdo->prepare('INSERT INTO team_member_chats (member_id, chat_id) VALUES (?, ?)');
                foreach ($chatIds as $cid) {
                    $linkChat->execute([$id, $cid]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            $fresh = get_member_row($id, (int) $user['id']);
            api_response([
                'ok' => true,
                'message' => $message,
                'member' => present_member($fresh ?? [], get_member_company_ids($id), get_member_project_ids($id), get_member_chat_ids($id)),
            ]);
        }

        case 'member.delete': {
            api_require_team_owner($user);
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $row = $id > 0 ? get_member_row($id, (int) $user['id']) : null;
            if (!$row) {
                api_error('Team member not found.', 404);
            }
            db()->prepare("DELETE FROM users WHERE id = ? AND role = 'member' AND owner_id = ?")->execute([$id, (int) $user['id']]);
            api_response(['ok' => true, 'message' => '“' . $row['display_name'] . '” was removed from your team.']);
        }

        /* ----------------------------- Account --------------------------- */
        case 'profile.save': {
            api_require_post();
            $input = api_input();
            $pdo = db();
            $errors = [];

            $rawDisplay = trim(preg_replace('/\s+/u', ' ', (string) ($input['display_name'] ?? '')) ?? '');
            if ($rawDisplay === '') {
                $errors['display_name'] = 'Display name is required.';
            } elseif (mb_strlen($rawDisplay) > 100) {
                $errors['display_name'] = 'Display name must be 100 characters or fewer.';
            }

            $rawUsername = trim((string) ($input['username'] ?? ''));
            if ($rawUsername === '') {
                $errors['username'] = 'Username is required.';
            } elseif (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $rawUsername)) {
                $errors['username'] = 'Use 3–30 letters, numbers, dots, dashes or underscores.';
            } else {
                $dup = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
                $dup->execute([$rawUsername, (int) $user['id']]);
                if ($dup->fetchColumn()) {
                    $errors['username'] = 'That username is already taken.';
                }
            }

            $rawEmail = trim((string) ($input['email'] ?? ''));
            if ($rawEmail !== '' && (!filter_var($rawEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($rawEmail) > 190)) {
                $errors['email'] = 'Enter a valid email address (max 190 characters).';
            }

            if ($errors) {
                api_error('Please fix the highlighted fields and try again.', 422, $errors);
            }

            $stmt = $pdo->prepare('UPDATE users SET display_name = ?, username = ?, email = ? WHERE id = ?');
            $stmt->execute([$rawDisplay, $rawUsername, $rawEmail !== '' ? $rawEmail : null, (int) $user['id']]);

            api_response(['ok' => true, 'message' => 'Profile updated successfully.']);
        }

        case 'password.change': {
            api_require_post();
            $input = api_input();
            $pdo = db();
            $errors = [];

            $current = (string) ($input['current_password'] ?? '');
            $new = (string) ($input['new_password'] ?? '');
            $confirm = (string) ($input['new_password_confirm'] ?? '');

            $freshUser = find_user_by_id((int) $user['id']);
            if (!$freshUser || !password_verify($current, (string) $freshUser['password_hash'])) {
                $errors['current_password'] = 'Your current password is incorrect.';
            }

            if (strlen($new) < 8) {
                $errors['new_password'] = 'New password must be at least 8 characters.';
            } elseif (strlen($new) > 72) {
                $errors['new_password'] = 'New password must be 72 characters or fewer.';
            } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
                $errors['new_password'] = 'Use at least one letter and one number.';
            } elseif ($current !== '' && hash_equals($current, $new)) {
                $errors['new_password'] = 'Choose a password different from your current one.';
            }

            if ($confirm === '') {
                $errors['new_password_confirm'] = 'Please confirm your new password.';
            } elseif (!hash_equals($new, $confirm)) {
                $errors['new_password_confirm'] = 'The password confirmation does not match.';
            }

            if ($errors) {
                api_error('Please fix the highlighted fields and try again.', 422, $errors);
            }

            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);

            // Sign out remembered sessions on other devices, then re-issue one for this browser if it uses remember-me.
            $del = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?');
            $del->execute([(int) $user['id']]);
            if (!empty($_COOKIE[REMEMBER_COOKIE])) {
                issue_remember_token((int) $user['id']);
            }

            api_response(['ok' => true, 'message' => 'Password changed successfully.']);
        }

        default:
            api_error('Unknown action.', 404);
    }
} catch (PDOException $e) {
    error_log('[PromptVault API] ' . $e->getMessage());
    api_error('A database error occurred. Please try again.', 500);
} catch (Throwable $e) {
    error_log('[PromptVault API] ' . $e->getMessage());
    api_error('Something went wrong. Please try again.', 500);
}
