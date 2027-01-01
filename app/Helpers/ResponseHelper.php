<?php

declare(strict_types=1);

class ResponseHelper
{
    public static function json(array $data): void
    {
        header('Content-Type: application/json');
        echo json_encode($data);
    }
}
