<?php

declare(strict_types=1);

final class Logic
{
    private object $db;

    public function __construct(object $db)
    {
        $this->db = $db;
    }

    public function create_order(int $user_id, float $total): array
    {
        if (!($user_id>0)) {
            return ['err' => 'bad_user'];
        }
        $order = $this->db->insert('orders', ['user_id' => $user_id, 'total' => $total]);
        return $order;
    }
}
