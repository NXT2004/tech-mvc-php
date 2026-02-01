<?php
require_once "app/Controller.php";

class ProductType extends Controller
{
    /**
     * Hiển thị danh sách loại sản phẩm
     * @return void
     */
    public function show()
    {
        $this->requireAdminRole([1,2]);
        $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 15;

        $obj = $this->model("ProductTypeModel");
        $result = $obj->searchTypes($keyword, $page, $perPage);

        $this->view("admin", [
            "page" => "ProductTypeView",
            "productTypeData" => $result['data'],
            "total" => $result['total'],
            "page_num" => $page,
            "per_page" => $perPage,
            "keyword" => $keyword
        ]);
    }

    /**
     * Thêm loại sản phẩm từ form POST
     * @return void
     */
    public function insert()
    {
        $this->requireAdminRole([1,2]);
        if ($_POST)
        {
            $obj = $this->model("ProductTypeModel");
            $obj->insert(
                $_POST["id"],
                $_POST["tenLoaiSP"],
                $_POST["moTaLoaiSP"]
            );
        }
        header("Location: ?url=ProductType/show");
        exit();
    }

    /**
     * Cập nhật loại sản phẩm từ form POST
     * @return void
     */
    public function update()
    {
        $this->requireAdminRole([1,2]);
        if ($_POST)
        {
            $obj = $this->model("ProductTypeModel");
            $obj->update(
                $_POST["id"],
                $_POST["tenLoaiSP"],
                $_POST["moTaLoaiSP"]
            );
        }
        header("Location: ?url=ProductType/show");
        exit();
    }

    /**
     * Xóa loại sản phẩm theo id
     * @param string $id
     * @return void
     */
    public function delete($id)
    {
        $this->requireAdminRole([1,2]);
        if ($id !== null)
        {
            $productModel = $this->model("ProductModel");
            $products = $productModel->getIdsByType($id);
            if (!empty($products)) {
                foreach ($products as $pid) {
                    $productModel->deleteWithRelations($pid);
                }
            }
            $obj = $this->model("ProductTypeModel");
            $obj->delete("loaiSP", $id);
        }
        header("Location: ?url=ProductType/show");
        exit();
    }
}
