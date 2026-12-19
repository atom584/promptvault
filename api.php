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

$action = (string) ($_GET['action'] ?? '');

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
            $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
            $filters = ['sort' => 'newest', 'limit' => $q === '' ? 6 : 8];
            if ($q !== '') {
                $filters['q'] = $q;
            }
            $rows = get_chats($filters);
            api_response([
                'ok' => true,
                'query' => $q,
                'items' => array_map('present_chat', $rows),
            ]);
        }

        case 'chat.get': {
            $id = (int) ($_GET['id'] ?? 0);
            $row = $id > 0 ? get_chat_row($id) : null;
            if (!$row) {
                api_error('Chat link not found.', 404);
            }
            api_response(['ok' => true, 'chat' => present_chat($row)]);
        }

        case 'company.get': {
            $id = (int) ($_GET['id'] ?? 0);
            $row = $id > 0 ? get_company_row($id) : null;
            if (!$row) {
                api_error('Company not found.', 404);
            }
            api_response(['ok' => true, 'company' => present_company($row)]);
        }

        /* ---------------------------- Companies -------------------------- */
        case 'company.save': {
            api_require_post();
            $input = api_input();
            $pdo = db();
            $id = (int) ($input['id'] ?? 0);
            $existing = null;

            if ($id > 0) {
                $existing = get_company_row($id);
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
                $dup = $pdo->prepare('SELECT id FROM companies WHERE name = ? AND id <> ? LIMIT 1');
                $dup->execute([$rawName, $id]);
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
                        'INSERT INTO companies (name, description, icon, color, logo_path) VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$name, $description, $icon, $color, $logoToStore]);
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

            $saved = get_company_row($id);
            api_response(['ok' => true, 'message' => $message, 'company' => present_company($saved ?? [])]);
        }

        case 'company.delete': {
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $company = $id > 0 ? get_company_row($id) : null;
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

        /* ------------------------------ Chats ---------------------------- */
        case 'chat.save': {
            api_require_post();
            $input = api_input();
            $pdo = db();
            $id = (int) ($input['id'] ?? 0);
            $existing = null;

            if ($id > 0) {
                $existing = get_chat_row($id);
                if (!$existing) {
                    api_error('Chat link not found.', 404);
                }
            }

            $errors = [];

            $companyId = (int) ($input['company_id'] ?? 0);
            $companyStmt = $pdo->prepare('SELECT id FROM companies WHERE id = ?');
            $companyStmt->execute([$companyId]);
            if (!$companyStmt->fetchColumn()) {
                $errors['company_id'] = 'Choose a company for this chat.';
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
                     SET company_id = ?, name = ?, platform = ?, custom_platform = ?, url = ?, description = ?, is_favorite = ?
                     WHERE id = ?'
                );
                $stmt->execute([$companyId, $name, $platform, $customPlatform, $url, $description, $isFavorite, $id]);
                $message = 'Chat link updated successfully.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO chats (company_id, name, platform, custom_platform, url, description, is_favorite)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$companyId, $name, $platform, $customPlatform, $url, $description, $isFavorite]);
                $id = (int) $pdo->lastInsertId();
                $message = 'Chat link added successfully.';
            }

            $saved = get_chat_row($id);
            api_response(['ok' => true, 'message' => $message, 'chat' => present_chat($saved ?? [])]);
        }

        case 'chat.delete': {
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $chat = $id > 0 ? get_chat_row($id) : null;
            if (!$chat) {
                api_error('Chat link not found.', 404);
            }
            $stmt = db()->prepare('DELETE FROM chats WHERE id = ?');
            $stmt->execute([$id]);
            api_response(['ok' => true, 'message' => '“' . $chat['name'] . '” was deleted.']);
        }

        case 'chat.toggle_favorite': {
            api_require_post();
            $input = api_input();
            $id = (int) ($input['id'] ?? 0);
            $chat = $id > 0 ? get_chat_row($id) : null;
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
