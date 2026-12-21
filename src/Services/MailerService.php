<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\MysqlRepository;

/**
 * Order Confirmation & Receipt Email Dispatcher (Section 2 & F4).
 * Saves a complete HTML email record in storage/emails/ + email_notifications table
 * and supports real SMTP dispatch when configured in config/config.php.
 */
final class MailerService
{
    public static function sendOrderConfirmation(array $order, MysqlRepository $repo): array
    {
        $subject = sprintf('Craftawak Order Confirmation — %s (%s)', $order['order_number'], $order['status']);
        $subject = str_replace(["\r", "\n"], '', $subject);
        $rowsHtml = '';
        foreach ($order['items'] as $item) {
            $rowsHtml .= sprintf(
                '<tr><td style="padding:8px;border-bottom:1px solid #e7dfd3;">%s</td><td style="padding:8px;border-bottom:1px solid #e7dfd3;text-align:center;">%d</td><td style="padding:8px;border-bottom:1px solid #e7dfd3;text-align:right;">RM %.2f</td></tr>',
                htmlspecialchars((string)$item['product_name_snapshot'], ENT_QUOTES, 'UTF-8'),
                (int)$item['quantity'],
                (float)$item['line_total']
            );
        }

        $html = sprintf(
            '<div style="font-family:Georgia,serif;max-width:620px;margin:0 auto;background:#FAF6EE;color:#1A2E23;padding:24px;border:1px solid #d9cbb6;">
                <h2 style="color:#1A3A2A;margin-top:0;">Terima Kasih, %s!</h2>
                <p style="font-family:sans-serif;font-size:14px;">Your Sarawak handicraft order <strong>%s</strong> has been received with status <strong>%s</strong>.</p>
                <table style="width:100%%;border-collapse:collapse;font-family:sans-serif;font-size:13px;background:#fff;">
                    <thead><tr style="background:#1A3A2A;color:#FAF6EE;"><th style="padding:8px;text-align:left;">Craft Item</th><th style="padding:8px;">Qty</th><th style="padding:8px;text-align:right;">Total</th></tr></thead>
                    <tbody>%s</tbody>
                </table>
                <p style="font-family:sans-serif;font-size:14px;text-align:right;margin-top:12px;">
                    Subtotal: RM %.2f<br>Discount: -RM %.2f<br>Shipping (%s): RM %.2f<br>
                    <strong style="font-size:16px;color:#9B2C1B;">Grand Total: RM %.2f</strong>
                </p>
                <p style="font-family:sans-serif;font-size:12px;color:#555;">Payment Method: %s (Ref: %s)<br>Delivery to: %s, %s %s, %s</p>
                <hr style="border:none;border-top:1px solid #d9cbb6;">
                <p style="font-family:sans-serif;font-size:11px;color:#666;">Craftawak — Kuching, Sarawak · Supporting Verified Local Artisans</p>
            </div>',
            htmlspecialchars((string)$order['shipping_name'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$order['order_number'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$order['status'], ENT_QUOTES, 'UTF-8'),
            $rowsHtml,
            (float)$order['subtotal'],
            (float)$order['discount_amount'],
            htmlspecialchars((string)$order['shipping_state'], ENT_QUOTES, 'UTF-8'),
            (float)$order['shipping_fee'],
            (float)$order['total_amount'],
            htmlspecialchars((string)$order['payment_method'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$order['payment_reference'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$order['shipping_address'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$order['shipping_postcode'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$order['shipping_city'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$order['shipping_state'], ENT_QUOTES, 'UTF-8')
        );

        $emailDir = STORAGE_PATH . '/emails';
        if (!is_dir($emailDir)) {
            mkdir($emailDir, 0775, true);
        }
        $fileName = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$order['order_number']) . '.html';
        file_put_contents($emailDir . '/' . $fileName, $html);

        $status = 'Logged';
        $memberEmail = str_replace(["\r", "\n"], '', (string)($order['member_email'] ?? ''));

        $status = 'Logged';
        if (SMTP_ENABLED && $memberEmail !== '') {
            $fromName = str_replace(["\r", "\n"], '', MAIL_FROM_NAME);
            $fromEmail = str_replace(["\r", "\n"], '', MAIL_FROM_EMAIL);
            $headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\nFrom: " . $fromName . ' <' . $fromEmail . ">\r\n";
            $sent = @mail($memberEmail, $subject, $html, $headers);
            $status = $sent ? 'Sent' : 'Logged';
        }

        $repo->logEmailNotification(
            (int)$order['id'],
            $memberEmail,
            $subject,
            $html,
            $status
        );

        return ['subject' => $subject, 'status' => $status, 'file' => $fileName, 'html' => $html];
    }
}
