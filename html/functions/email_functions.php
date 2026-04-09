<?php

// Load BASE_PATH (root /html)
require_once dirname(__DIR__) . '/base.php';

require_once BASE_PATH . '/vendor/autoload.php';
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/email.php';



// functions/email_functions.php
// require_once __DIR__ . '/../vendor/autoload.php'; // PHPMailer autoload
// require_once __DIR__ . '/../config/email.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception; 

function db(): mysqli {
    static $conn = null;
    if ($conn) return $conn;
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    return $conn;
}

function mailer(): PHPMailer {
    $m = new PHPMailer(true);
    $m->isSMTP();
    $m->Host = SMTP_HOST;
    $m->Port = SMTP_PORT;
    $m->SMTPAuth = true;
    $m->Username = SMTP_USER;
    $m->Password = SMTP_PASS;
    $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $m->setFrom(SMTP_FROM, SMTP_FROM_NAME);
    $m->isHTML(true);
    $m->CharSet = 'UTF-8';
    return $m;
}

/**
 * Safe simple template rendering.
 * - Replaces {{key}} with $data[key]
 * - For HTML body, values are HTML-escaped by default.
 *   Pass raw HTML with ['_raw_keys' => ['content']] to keep some keys unescaped.
 */
function render_template(string $tpl, array $data, bool $isHtml = true): string {
    $rawKeys = $data['_raw_keys'] ?? [];
    $out = $tpl;

    // Add built-ins
    if (!isset($data['NOW'])) $data['NOW'] = date('Y-m-d H:i:s');

    foreach ($data as $k => $v) {
        if ($k === '_raw_keys') continue;
        $needle = '{{' . $k . '}}';
        if ($isHtml) {
            $val = in_array($k, $rawKeys, true) ? (string)$v : htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        } else {
            $val = (string)$v; // plain text
        }
        $out = str_replace($needle, $val, $out);
    }
    // Unreplaced placeholders → empty string (optional)
    $out = preg_replace('/\{\{[a-zA-Z0-9_]+\}\}/', '', $out);
    return $out;
}

/** Load template by code (active only). */
function get_template_by_code(string $code): ?array {
    $stmt = db()->prepare("SELECT code,name,subject_tpl,body_html,body_text FROM email_templates WHERE code=? AND is_active=1");
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    return $row ?: null;
}

/** Resolve secure attachment path relative to SECURE_ATTACH_BASE and ensure it stays inside. */
function resolve_attachment_path(string $relative): ?string {
    $base = rtrim(SECURE_ATTACH_BASE, '/');
    $real = realpath($base . '/' . ltrim($relative, '/'));
    if ($real === false) return null;
    if (strpos($real, $base . '/') !== 0 && $real !== $base) return null; // path traversal guard
    if (!is_file($real) || !is_readable($real)) return null;
    return $real;
}

/**
 * Enqueue email for later sending.
 * - $templateCode: template code to render
 * - $data: placeholder values
 * - $attachments: array of RELATIVE paths under SECURE_ATTACH_BASE
 * - $scheduleAt: 'Y-m-d H:i:s' or null
 */
// function enqueue_email(string $toEmail, string $toName, string $templateCode, array $data = [], array $attachments = [], ?string $scheduleAt = null, int $priority = 5): ?int {
    // $tpl = get_template_by_code($templateCode);
    // if (!$tpl) return null;

    // $subject = render_template($tpl['subject_tpl'], $data, false);
    // $html = render_template($tpl['body_html'], $data, true);
    // $text = $tpl['body_text'] ? render_template($tpl['body_text'], $data, false) : null;

   
    // $cleanAttach = [];
    // foreach ($attachments as $rel) {
        // if (resolve_attachment_path($rel)) $cleanAttach[] = $rel;
    // }

    // $stmt = db()->prepare(
        // "INSERT INTO email_queue (to_email,to_name,template_code,subject,body_html,body_text,data_json,attachments_json,priority,scheduled_at,status)
         // VALUES (?,?,?,?,?,?,?,?,?, ?, 'pending')"
    // );

    // $dataJson = json_encode($data, JSON_UNESCAPED_UNICODE);
    // $attJson  = json_encode($cleanAttach, JSON_UNESCAPED_UNICODE);
    // $stmt->bind_param(
        // 'ssssssssis',
        // $toEmail, $toName, $templateCode, $subject, $html, $text, $dataJson, $attJson, $priority, $scheduleAt
    // );
    // $ok = $stmt->execute();
    // return $ok ? (int)$stmt->insert_id : null;
// }

function enqueue_email(
    string $toEmail,
    string $toName,
    string $templateCode,
    array $data = [],
    array $attachments = [],
    ?string $scheduleAt = null,
    int $priority = 5
): ?int {

    $tpl = get_template_by_code($templateCode);
    if (!$tpl) return null;

    $subject = render_template($tpl['subject_tpl'], $data, false);
    $html    = render_template($tpl['body_html'], $data, true);
    $text    = $tpl['body_text'] ? render_template($tpl['body_text'], $data, false) : '';

    // Normalize nullable fields for mysqli bind_param safety
    $toName     = $toName ?? '';
    $text       = $text ?? '';
    $scheduleAt = $scheduleAt ?? null; // keep null if your column allows null

    // Validate/normalize attachment list (keep RELATIVE names in DB)
    $cleanAttach = [];
    foreach ($attachments as $rel) {
        if (!is_string($rel)) continue;
        $rel = trim($rel);
        if ($rel === '') continue;

        // prevent duplicates
        if (in_array($rel, $cleanAttach, true)) continue;

        // must exist under SECURE_ATTACH_BASE
        if (resolve_attachment_path($rel)) {
            $cleanAttach[] = $rel;
        }
    }

    // Encode JSON safely
    $dataJson = json_encode($data, JSON_UNESCAPED_UNICODE);
    if ($dataJson === false) {
        $dataJson = '{}';
    }

    $attJson = json_encode($cleanAttach, JSON_UNESCAPED_UNICODE);
    if ($attJson === false) {
        $attJson = '[]';
    }

    // Prepare statement
    $sql = "INSERT INTO email_queue
            (to_email,to_name,template_code,subject,body_html,body_text,data_json,attachments_json,priority,scheduled_at,status)
            VALUES (?,?,?,?,?,?,?,?,?, ?, 'pending')";

    $stmt = db()->prepare($sql);
    if (!$stmt) {
        error_log("enqueue_email prepare failed: " . db()->error);
        return null;
    }

    // NOTE:
    // types: to_email(s) to_name(s) template_code(s) subject(s) body_html(s) body_text(s) data_json(s) attachments_json(s) priority(i) scheduled_at(s)
    // If scheduled_at is NULL, still bind as string and pass NULL may work; if not, pass '' and let DB treat '' as NULL (not ideal).
    // Better: allow NULL and bind as string, mysqli will send NULL correctly if variable is NULL.
    $stmt->bind_param(
        'ssssssssis',
        $toEmail,
        $toName,
        $templateCode,
        $subject,
        $html,
        $text,
        $dataJson,
        $attJson,
        $priority,
        $scheduleAt
    );

    $ok = $stmt->execute();
    if (!$ok) {
        error_log("enqueue_email execute failed: " . $stmt->error);
        return null;
    }

    return (int)$stmt->insert_id;
}





/** Worker: fetch a batch of pending emails (ordered by priority, schedule, id) */
function fetch_pending_batch(int $limit = 20): array {
    $sql = "SELECT * FROM email_queue
            WHERE status='pending'
              AND (scheduled_at IS NULL OR scheduled_at <= NOW())
              AND (next_attempt_at IS NULL OR next_attempt_at <= NOW())
            ORDER BY priority ASC, COALESCE(scheduled_at, NOW()) ASC, id ASC
            LIMIT ?";
    $stmt = db()->prepare($sql);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $res = $stmt->get_result();
    return $res->fetch_all(MYSQLI_ASSOC);
}


/** Send a single queue row via PHPMailer */
function send_queue_row(array $row): bool {
    $id = (int)$row['id'];

    // optimistic lock
    $stmt = db()->prepare("UPDATE email_queue SET status='sending', attempt_count=attempt_count+1 WHERE id=? AND status='pending'");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    if ($stmt->affected_rows === 0) return false;

    try {
        $m = mailer();
        $m->addAddress($row['to_email'], $row['to_name'] ?: '');
        $m->Subject = $row['subject'];
        $m->Body    = $row['body_html'];
        if (!empty($row['body_text'])) $m->AltBody = $row['body_text'];

        // $attachments = $row['attachments_json'] ? json_decode($row['attachments_json'], true) : [];
        // foreach ($attachments as $rel) {
            // $full = resolve_attachment_path($rel);
            // if ($full) $m->addAttachment($full);
        // }
		
		$attachments = $row['attachments_json'] ? json_decode($row['attachments_json'], true) : [];
		foreach ($attachments as $rel) {
			$full = resolve_attachment_path($rel);
			if ($full) {
				// Dapatkan nama asal fail
				$originalName = basename($full);

				// Tentukan nama baru untuk penerima
				// Contoh: "Dokumen.pdf" atau guna pattern khas
				$newName = 'lampiran-' . $row['id'] . '.pdf';

				// Attach dengan nama baru
				$m->addAttachment($full, $newName);
			}
		}

        if ($m->send()) {
            $msgId = $m->getLastMessageID();
            $stmt2 = db()->prepare("UPDATE email_queue SET status='sent', sent_at=NOW(), message_id=?, last_error=NULL WHERE id=?");
            $stmt2->bind_param('si', $msgId, $id);
            $stmt2->execute();
            return true;
        }
        throw new Exception('PHPMailer send() returned false');
    } catch (Exception $e) {
        $err = $e->getMessage();

        // simple retry policy
        $max = MAX_RETRY;
        $backoffMinutes = min(60, 2 ** max(0, (int)$row['attempt_count'])); // 1,2,4,8... up to 60

        $stmt3 = db()->prepare("
            UPDATE email_queue
               SET status=IF(attempt_count>=?, 'failed','pending'),
                   last_error=?,
                   sent_at=NULL,
                   next_attempt_at=IF(attempt_count>=?, NULL, DATE_ADD(NOW(), INTERVAL ? MINUTE))
             WHERE id=?");
        $stmt3->bind_param('isiis', $max, $err, $max, $backoffMinutes, $id);
        $stmt3->execute();

        return false;
    }
}

