<?php
/**
 * PharmacyX Mailer (PHPMailer-ready + Native STARTTLS/SSL SMTP fallback)
 *
 * Uses PHPMailer automatically if installed at:
 *   - vendor/autoload.php
 *   - includes/PHPMailer/src/PHPMailer.php
 * Otherwise uses a pure-PHP authenticated SMTP client over TLS/SSL sockets.
 *
 * SECURITY:
 *   - Never exposes SMTP credentials or raw SMTP transcripts to visitors.
 *   - All failures are logged server-side via error_log().
 */

require_once __DIR__ . '/email_config.php';

/**
 * Strip CR/LF to prevent email header injection.
 */
function mail_clean_header(string $value): string
{
    return trim(str_replace(["\r", "\n", "\0"], '', $value));
}

/**
 * Wrap email content in a clean responsive HTML layout.
 */
function render_email_html(string $title, string $bodyHtml): string
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $year = date('Y');
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$safeTitle}</title>
</head>
<body style="margin:0;padding:0;background:#f4f7fb;font-family:Roboto,Arial,sans-serif;color:#333333;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7fb;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e3e9f2;">
          <tr>
            <td style="background:#0098DA;color:#ffffff;padding:20px 28px;">
              <h1 style="margin:0;font-size:22px;font-weight:700;">PharmacyX</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;font-size:15px;line-height:1.6;color:#444444;">
              <h2 style="margin:0 0 14px 0;font-size:19px;color:#111111;">{$safeTitle}</h2>
              {$bodyHtml}
            </td>
          </tr>
          <tr>
            <td style="background:#f8fafc;padding:16px 28px;font-size:12px;color:#667085;border-top:1px solid #e3e9f2;">
              &copy; {$year} PharmacyX. This is an automated notification — please do not share your password or payment details by email.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

/**
 * Attempt to send via PHPMailer if installed.
 * Returns null if PHPMailer is not installed, otherwise bool.
 */
function try_send_with_phpmailer(array $cfg, string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): ?bool
{
    $root = dirname(__DIR__);
    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        if (is_file($root . '/vendor/autoload.php')) {
            require_once $root . '/vendor/autoload.php';
        } elseif (is_file(__DIR__ . '/PHPMailer/src/PHPMailer.php')) {
            require_once __DIR__ . '/PHPMailer/src/Exception.php';
            require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
            require_once __DIR__ . '/PHPMailer/src/SMTP.php';
        }
    }

    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return null;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $cfg['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $cfg['smtp_username'];
        $mail->Password = $cfg['smtp_password'];
        $mail->Port = $cfg['smtp_port'];
        $mail->Timeout = $cfg['smtp_timeout'];
        $mail->CharSet = 'UTF-8';

        if ($cfg['smtp_encryption'] === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->setFrom($cfg['smtp_from_email'], $cfg['smtp_from_name']);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $textBody;

        $mail->send();
        return true;
    } catch (Throwable $e) {
        error_log('[PharmacyX][SMTP][PHPMailer] Send failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Read a complete SMTP response (handles multi-line responses).
 */
function smtp_read_response($socket): string
{
    $response = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $response;
}

/**
 * Send an SMTP command and validate expected response code(s).
 */
function smtp_expect($socket, string $command, array $expectedCodes, string &$lastError): bool
{
    if ($command !== '') {
        fwrite($socket, $command . "\r\n");
    }
    $response = smtp_read_response($socket);
    $code = (int)substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        $lastError = 'SMTP unexpected response (' . $code . ')';
        error_log('[PharmacyX][SMTP] ' . $lastError . ' for stage; detail: ' . trim($response));
        return false;
    }
    return true;
}

/**
 * Native pure-PHP authenticated SMTP client supporting STARTTLS (587) & SSL (465).
 */
function send_via_native_smtp(array $cfg, string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody, ?string &$errorOut = null): bool
{
    $lastError = '';
    $host = $cfg['smtp_host'];
    $port = (int)$cfg['smtp_port'];
    $enc = strtolower($cfg['smtp_encryption']);
    $timeout = (int)($cfg['smtp_timeout'] ?: 15);

    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ]);

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        $errorOut = 'Unable to connect to SMTP server.';
        error_log("[PharmacyX][SMTP] Connection failed ({$errno}): {$errstr}");
        return false;
    }
    stream_set_timeout($socket, $timeout);

    $ehloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string)($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';

    try {
        if (!smtp_expect($socket, '', [220], $lastError)) {
            throw new RuntimeException($lastError);
        }
        if (!smtp_expect($socket, 'EHLO ' . $ehloHost, [250], $lastError)) {
            throw new RuntimeException($lastError);
        }

        if ($enc === 'tls') {
            if (!smtp_expect($socket, 'STARTTLS', [220], $lastError)) {
                throw new RuntimeException($lastError);
            }
            $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            if (!$cryptoOk) {
                throw new RuntimeException('STARTTLS negotiation failed.');
            }
            if (!smtp_expect($socket, 'EHLO ' . $ehloHost, [250], $lastError)) {
                throw new RuntimeException($lastError);
            }
        }

        if (!smtp_expect($socket, 'AUTH LOGIN', [334], $lastError)) {
            throw new RuntimeException($lastError);
        }
        if (!smtp_expect($socket, base64_encode($cfg['smtp_username']), [334], $lastError)) {
            throw new RuntimeException('SMTP username rejected.');
        }
        if (!smtp_expect($socket, base64_encode($cfg['smtp_password']), [235], $lastError)) {
            throw new RuntimeException('SMTP authentication failed.');
        }

        $fromEmail = mail_clean_header($cfg['smtp_from_email']);
        $fromName = mail_clean_header($cfg['smtp_from_name']);
        $cleanTo = mail_clean_header($toEmail);
        $cleanToName = mail_clean_header($toName);
        $cleanSubject = mail_clean_header($subject);

        if (!smtp_expect($socket, 'MAIL FROM:<' . $fromEmail . '>', [250], $lastError)) {
            throw new RuntimeException($lastError);
        }
        if (!smtp_expect($socket, 'RCPT TO:<' . $cleanTo . '>', [250, 251], $lastError)) {
            throw new RuntimeException($lastError);
        }
        if (!smtp_expect($socket, 'DATA', [354], $lastError)) {
            throw new RuntimeException($lastError);
        }

        $boundary = '=_PX_' . bin2hex(random_bytes(12));
        $encodedSubject = '=?UTF-8?B?' . base64_encode($cleanSubject) . '?=';
        $fromHeader = $fromName !== '' ? '=?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromEmail . '>' : '<' . $fromEmail . '>';
        $toHeader = $cleanToName !== '' ? '=?UTF-8?B?' . base64_encode($cleanToName) . '?= <' . $cleanTo . '>' : '<' . $cleanTo . '>';

        $headers = [
            'Date: ' . date('r'),
            'From: ' . $fromHeader,
            'To: ' . $toHeader,
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: PharmacyX Mailer',
        ];

        $body = implode("\r\n", $headers) . "\r\n\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($textBody)) . "\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($htmlBody)) . "\r\n"
            . '--' . $boundary . "--\r\n.";

        if (!smtp_expect($socket, $body, [250], $lastError)) {
            throw new RuntimeException($lastError);
        }

        fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        $errorOut = $e->getMessage();
        error_log('[PharmacyX][SMTP] ' . $errorOut);
        if (is_resource($socket)) {
            fclose($socket);
        }
        return false;
    }
}

/**
 * Send an email (HTML + plain-text fallback).
 */
function send_email(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): bool
{
    $cfg = get_email_config();

    if (!$cfg['smtp_enabled'] || $cfg['smtp_host'] === '' || $cfg['smtp_username'] === '' || $cfg['smtp_password'] === '') {
        error_log('[PharmacyX][SMTP] Skipped email "' . $subject . '" — SMTP not enabled/configured.');
        return false;
    }

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('[PharmacyX][SMTP] Invalid recipient email rejected.');
        return false;
    }

    if ($textBody === '') {
        $textBody = trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</tr>'], "\n", $htmlBody)), ENT_QUOTES, 'UTF-8'));
    }

    $pmResult = try_send_with_phpmailer($cfg, $toEmail, $toName, $subject, $htmlBody, $textBody);
    if ($pmResult !== null) {
        return $pmResult;
    }

    $err = null;
    return send_via_native_smtp($cfg, $toEmail, $toName, $subject, $htmlBody, $textBody, $err);
}

/**
 * Test SMTP connectivity & authentication without sending an email.
 *
 * @return array{ok:bool, message:string}
 */
function test_smtp_connection(): array
{
    $cfg = get_email_config();
    if (!$cfg['smtp_enabled'] || $cfg['smtp_host'] === '' || $cfg['smtp_username'] === '' || $cfg['smtp_password'] === '') {
        return ['ok' => false, 'message' => 'SMTP is not enabled or missing required credentials.'];
    }

    $enc = strtolower($cfg['smtp_encryption']);
    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['smtp_host'] . ':' . (int)$cfg['smtp_port'];
    $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false]]);
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($remote, $errno, $errstr, (int)$cfg['smtp_timeout'], STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        error_log("[PharmacyX][SMTP][Test] Connect failed ({$errno}): {$errstr}");
        return ['ok' => false, 'message' => 'Connection to SMTP server failed. Check host/port/firewall.'];
    }
    stream_set_timeout($socket, (int)$cfg['smtp_timeout']);
    $lastError = '';
    $ehloHost = 'localhost';

    try {
        if (!smtp_expect($socket, '', [220], $lastError)) throw new RuntimeException($lastError);
        if (!smtp_expect($socket, 'EHLO ' . $ehloHost, [250], $lastError)) throw new RuntimeException($lastError);
        if ($enc === 'tls') {
            if (!smtp_expect($socket, 'STARTTLS', [220], $lastError)) throw new RuntimeException($lastError);
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS negotiation failed.');
            }
            if (!smtp_expect($socket, 'EHLO ' . $ehloHost, [250], $lastError)) throw new RuntimeException($lastError);
        }
        if (!smtp_expect($socket, 'AUTH LOGIN', [334], $lastError)) throw new RuntimeException($lastError);
        if (!smtp_expect($socket, base64_encode($cfg['smtp_username']), [334], $lastError)) throw new RuntimeException('Username rejected.');
        if (!smtp_expect($socket, base64_encode($cfg['smtp_password']), [235], $lastError)) throw new RuntimeException('Authentication failed.');
        fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return ['ok' => true, 'message' => 'SMTP connection and authentication succeeded.'];
    } catch (Throwable $e) {
        error_log('[PharmacyX][SMTP][Test] ' . $e->getMessage());
        if (is_resource($socket)) fclose($socket);
        return ['ok' => false, 'message' => 'SMTP handshake/auth failed. Check error log for details.'];
    }
}

/* ============================================================================
 * Domain Notification Templates
 * ============================================================================ */

function send_registration_email(string $toEmail, string $firstName, string $username): bool
{
    $safeFirst = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
    $safeUser = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
    $html = render_email_html(
        'Welcome to PharmacyX!',
        "<p>Hi {$safeFirst},</p>
         <p>Your PharmacyX customer account has been created successfully.</p>
         <p><strong>Username:</strong> {$safeUser}</p>
         <p>You can now sign in to browse products, place orders, and upload prescriptions securely.</p>"
    );
    $text = "Hi {$firstName},\n\nYour PharmacyX account is ready.\nUsername: {$username}\n\nThank you for joining PharmacyX.";
    return send_email($toEmail, $firstName, 'Welcome to PharmacyX', $html, $text);
}

function send_password_reset_email(string $toEmail, string $firstName, string $resetLink): bool
{
    $safeFirst = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');
    $html = render_email_html(
        'Password Reset Request',
        "<p>Hi {$safeFirst},</p>
         <p>We received a request to reset your PharmacyX password. Click the button below within <strong>1 hour</strong>:</p>
         <p style='margin:22px 0;'><a href='{$safeLink}' style='background:#0098DA;color:#ffffff;padding:12px 22px;text-decoration:none;border-radius:6px;display:inline-block;'>Reset Password</a></p>
         <p style='font-size:13px;color:#667085;'>If you did not request this, you can safely ignore this email.</p>"
    );
    $text = "Hi {$firstName},\n\nReset your PharmacyX password using this link (expires in 1 hour):\n{$resetLink}\n\nIf you did not request this, ignore this email.";
    return send_email($toEmail, $firstName, 'PharmacyX Password Reset', $html, $text);
}

function send_order_confirmation_email(string $toEmail, string $customerName, int $orderId, string $productName, int $qty, float $total): bool
{
    $safeName = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
    $safeProduct = htmlspecialchars($productName, ENT_QUOTES, 'UTF-8');
    $totalFmt = number_format($total, 2);
    $html = render_email_html(
        "Order Confirmation #{$orderId}",
        "<p>Hi {$safeName},</p>
         <p>Thank you for your order! We have received your order details:</p>
         <table style='width:100%;border-collapse:collapse;margin:16px 0;'>
           <tr><td style='padding:6px 0;color:#667085;'>Order ID</td><td style='padding:6px 0;'><strong>#{$orderId}</strong></td></tr>
           <tr><td style='padding:6px 0;color:#667085;'>Product</td><td style='padding:6px 0;'>{$safeProduct}</td></tr>
           <tr><td style='padding:6px 0;color:#667085;'>Quantity</td><td style='padding:6px 0;'>{$qty}</td></tr>
           <tr><td style='padding:6px 0;color:#667085;'>Total</td><td style='padding:6px 0;'><strong>Rs. {$totalFmt}</strong></td></tr>
         </table>
         <p>Please upload your payment slip in the payment step if you haven't already.</p>"
    );
    $text = "Hi {$customerName},\n\nOrder #{$orderId} received.\nProduct: {$productName}\nQty: {$qty}\nTotal: Rs. {$totalFmt}\n\nThank you for shopping with PharmacyX.";
    return send_email($toEmail, $customerName, "PharmacyX Order Confirmation #{$orderId}", $html, $text);
}

function send_order_status_email(string $toEmail, string $customerName, int $orderId, string $newStatus): bool
{
    $safeName = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
    $safeStatus = htmlspecialchars($newStatus, ENT_QUOTES, 'UTF-8');
    $html = render_email_html(
        "Order #{$orderId} Status Updated",
        "<p>Hi {$safeName},</p>
         <p>Your PharmacyX order <strong>#{$orderId}</strong> has been updated to: <strong>{$safeStatus}</strong>.</p>
         <p>Sign in to your account and visit <strong>My Orders</strong> for full details.</p>"
    );
    $text = "Hi {$customerName},\n\nYour PharmacyX order #{$orderId} is now: {$newStatus}.";
    return send_email($toEmail, $customerName, "PharmacyX Order #{$orderId} — {$newStatus}", $html, $text);
}

function send_prescription_submission_email(string $toEmail, string $customerName, int $messageId, bool $hasAttachment): bool
{
    $safeName = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
    $attachLine = $hasAttachment ? 'Your prescription/attachment was uploaded securely.' : 'No file attachment was included.';
    $html = render_email_html(
        'Prescription / Inquiry Received',
        "<p>Hi {$safeName},</p>
         <p>We received your message (Reference <strong>#{$messageId}</strong>).</p>
         <p>{$attachLine}</p>
         <p>Our pharmacist team will review it and reply in your account Inbox shortly.</p>"
    );
    $text = "Hi {$customerName},\n\nWe received your inquiry/prescription (Ref #{$messageId}).\n{$attachLine}";
    $ok = send_email($toEmail, $customerName, "PharmacyX Inquiry Received (#{$messageId})", $html, $text);

    // Notify admin as well
    $cfg = get_email_config();
    if ($cfg['admin_notify_email'] !== '') {
        $adminHtml = render_email_html(
            "New Inquiry / Prescription (#{$messageId})",
            "<p>A new message was submitted by <strong>{$safeName}</strong> (" . htmlspecialchars($toEmail, ENT_QUOTES, 'UTF-8') . ").</p>
             <p>Attachment included: <strong>" . ($hasAttachment ? 'Yes (view in Admin DB)' : 'No') . "</strong></p>"
        );
        send_email($cfg['admin_notify_email'], 'PharmacyX Admin', "New Inquiry/Prescription #{$messageId}", $adminHtml);
    }

    return $ok;
}

function send_admin_order_notification(int $orderId, string $customerUsername, string $productName, int $qty, float $total): bool
{
    $cfg = get_email_config();
    if ($cfg['admin_notify_email'] === '') {
        return false;
    }
    $safeUser = htmlspecialchars($customerUsername, ENT_QUOTES, 'UTF-8');
    $safeProduct = htmlspecialchars($productName, ENT_QUOTES, 'UTF-8');
    $totalFmt = number_format($total, 2);
    $html = render_email_html(
        "New Order Placed (#{$orderId})",
        "<p>A new order has been placed on PharmacyX.</p>
         <p><strong>Order ID:</strong> #{$orderId}<br>
            <strong>Customer:</strong> {$safeUser}<br>
            <strong>Product:</strong> {$safeProduct}<br>
            <strong>Quantity:</strong> {$qty}<br>
            <strong>Total:</strong> Rs. {$totalFmt}</p>
         <p>Please review the order and payment slip in the Admin Dashboard.</p>"
    );
    $text = "New Order #{$orderId}\nCustomer: {$customerUsername}\nProduct: {$productName}\nQty: {$qty}\nTotal: Rs. {$totalFmt}";
    return send_email($cfg['admin_notify_email'], 'PharmacyX Admin', "New Order #{$orderId} — PharmacyX", $html, $text);
}

