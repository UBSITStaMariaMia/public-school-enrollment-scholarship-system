<?php
declare(strict_types=1);

function portal_dialog_redirect(string $path, ?string $rowId = null): never
{
    if (($_SERVER['HTTP_X_PORTAL_DIALOG'] ?? '') === '1') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['location' => BASE_URL . $path, 'rowId' => $rowId]);
        exit;
    }

    redirect($path);
}
