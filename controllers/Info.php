<?php
require_once "app/Controller.php";

class Info extends Controller
{
    /**
     * Hiển thị trang thông tin (markdown) ngoài site.
     * @return void
     */
    public function show()
    {
        $model = $this->model("InfoPageModel");
        $files = $model->listPages();
        $selected = $model->getActiveFileName();
        if (!$selected) {
            $selected = $files[0]['name'] ?? null;
        }
        $page = $selected ? $model->readPage($selected) : null;

        require_once './views/home.php';
        $this->view("front/InfoView", [
            "page" => $page,
            "files" => $files,
            "selectedFile" => $selected
        ]);
    }
}
