<?php

class AdminViewHelper
{
    /**
     * @param string $status
     * @return string
     */
    public static function labelOrderStatus($status)
    {
        $map = [
            'requesting' => 'Chờ xử lý',
            'shipping' => 'Đang giao',
            'done' => 'Hoàn tất',
            'cancelled' => 'Đã hủy',
        ];

        return $map[$status] ?? $status;
    }

    /**
     * @param string $status
     * @return string
     */
    public static function labelPurchaseOrderStatus($status)
    {
        $map = [
            'draft' => 'Nháp',
            'ordered' => 'Đã đặt',
            'received' => 'Đã nhận',
            'cancelled' => 'Đã hủy',
        ];

        return $map[$status] ?? $status;
    }

    /**
     * @param string $type
     * @return string
     */
    public static function labelInventoryChange($type)
    {
        $map = [
            'adjust' => 'Điều chỉnh',
            'export' => 'Xuất kho',
            'import' => 'Nhập kho',
        ];

        return $map[$type] ?? $type;
    }
}
