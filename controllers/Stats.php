<?php
require_once "app/Controller.php";

class Stats extends Controller
{
    private function json($data)
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    private function parseRange($defaultDays = 14)
    {
        $to = isset($_GET['to']) ? $_GET['to'] : date('Y-m-d');
        $from = isset($_GET['from']) ? $_GET['from'] : date('Y-m-d', strtotime("-{$defaultDays} days", strtotime($to)));
        return [$from, $to];
    }

    public function revenue14days()
    {
        $this->requireAdminRole([1,2,4]);
        list($from, $to) = $this->parseRange(14);
        $orderModel = $this->model('OrderModel');
        $data = $orderModel->getDailyRevenue($from, $to);
        $this->json(['from' => $from, 'to' => $to, 'data' => $data]);
    }

    public function revenueAggregate()
    {
        $this->requireAdminRole([1,2,4]);
        list($from, $to) = $this->parseRange(30);
        $mode = isset($_GET['mode']) ? $_GET['mode'] : 'day';
        $orderModel = $this->model('OrderModel');
        $data = $orderModel->getAggregateRevenue($mode, $from, $to);
        $this->json(['from' => $from, 'to' => $to, 'mode' => $mode, 'data' => $data]);
    }

    public function productSales()
    {
        $this->requireAdminRole([1,2,4]);
        list($from, $to) = $this->parseRange(365);
        $type = isset($_GET['type']) && $_GET['type'] === 'slow' ? 'slow' : 'best';
        $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 10;
        $minQty = isset($_GET['minQty']) ? max(0, (int)$_GET['minQty']) : 0;
        $ascending = $type === 'slow';

        $detailModel = $this->model('OrderDetailModel');
        $data = $detailModel->getProductSales($from, $to, $limit, $ascending, $minQty);
        $this->json(['from' => $from, 'to' => $to, 'type' => $type, 'data' => $data]);
    }
}
