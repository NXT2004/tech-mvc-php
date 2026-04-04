<?php
require_once "app/Controller.php";

class Post extends Controller
{
    /**
     * Hiển thị trang quản lý bài viết
     * @return void
     */
    public function show()
    {
        $this->requireAdminRole([1,3]);
        $obj = new PostModel();
        $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';
        $from = isset($_GET['from']) ? $_GET['from'] : null;
        $to = isset($_GET['to']) ? $_GET['to'] : null;
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 15;
        $result = $obj->searchPosts($keyword, $sort, $page, $perPage, $from, $to);
        $this->view("admin", [
            "page" => "PostView",
            "postData" => $result['data'],
            "total" => $result['total'],
            "page_num" => $page,
            "per_page" => $perPage,
            "filters" => [
                'keyword' => $keyword,
                'sort' => $sort,
                'from' => $from,
                'to' => $to
            ]
        ]);
    }

    /**
     * Hiển thị danh sách bài viết (front-end) - chỉ bài đã xuất bản
     * @return void
     */
    public function listPosts()
    {
        $model = new PostModel();
        $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';
        $from = isset($_GET['from']) ? $_GET['from'] : null;
        $to = isset($_GET['to']) ? $_GET['to'] : null;
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 10;
        $res = $model->searchPublished($keyword, $from, $to, $sort, $page, $perPage);
        $posts = $res['data'];
        $this->renderFrontView("front/post/PostListView", [
            "posts" => $posts,
            "total" => $res['total'],
            "page" => $page,
            "per_page" => $perPage,
            "filters" => [
                'keyword' => $keyword,
                'sort' => $sort,
                'from' => $from,
                'to' => $to
            ]
        ], [
            'seoTitle' => 'Danh sách bộ sưu tập',
        ]);
    }

    /**
     * Hiển thị chi tiết một bài viết (front-end)
     * @param string $id
     * @return void
     */
    public function detail($id)
    {
        $model = new PostModel();
        $post = $model->find('post', $id);
        if ($post && !empty($post['isPublished']) && $post['isPublished']) {
            $this->renderFrontView("front/post/PostDetailView", ["post" => $post], [
                'seoTitle' => $post['tieuDe'] ?? 'Chi tiết bộ sưu tập',
            ]);
        } else {
            $this->renderFrontView('front/MessageView', [
                'type' => 'danger',
                'message' => 'Bài viết không tồn tại hoặc chưa được xuất bản.',
                'actionUrl' => APP_URL . '/Post/listPosts',
                'actionLabel' => 'Quay lại danh sách',
            ], [
                'seoTitle' => 'Không tìm thấy bài viết',
            ]);
        }
    }

    /**
     * Thêm bài viết mới từ form POST
     * @return void
     */
    public function insert()
    {
        $this->requireAdminRole([1,3]);
        if ($_POST)
        {
            $hinhAnhPath = '';
            if (isset($_FILES['hinhAnhFile']) && $_FILES['hinhAnhFile']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'public/img/posts/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileName = uniqid() . '_' . basename($_FILES['hinhAnhFile']['name']);
                $targetFile = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['hinhAnhFile']['tmp_name'], $targetFile)) {
                    $hinhAnhPath = 'img/posts/' . $fileName;
                }
            }
            // checkbox 'isPublished' may be absent when unchecked
            $isPublished = isset($_POST['isPublished']) && $_POST['isPublished'] ? 1 : 0;
            $obj = new PostModel();
            // model now generates its own unique id
            $obj->insert(
                $_POST["tieuDe"],
                $_POST["noiDung"],
                $hinhAnhPath,
                $isPublished,
                date('Y-m-d H:i:s')
            );
        }
        header("Location: ?url=Post/show");
        exit();
    }

    /**
     * Cập nhật bài viết từ form POST
     * @return void
     */
    public function update()
    {
        $this->requireAdminRole([1,3]);
        if ($_POST)
        {
            $hinhAnhPath = $_POST["hinhAnh"];
            if (isset($_FILES['hinhAnhFile']) && $_FILES['hinhAnhFile']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'public/img/posts/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileName = uniqid() . '_' . basename($_FILES['hinhAnhFile']['name']);
                $targetFile = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['hinhAnhFile']['tmp_name'], $targetFile)) {
                    $hinhAnhPath = 'img/posts/' . $fileName;
                }
            }
            $isPublished = isset($_POST['isPublished']) && $_POST['isPublished'] ? 1 : 0;
            $obj = new PostModel();
            $obj->update(
                $_POST["id"],
                $_POST["tieuDe"],
                $_POST["noiDung"],
                $hinhAnhPath,
                $isPublished,
                $_POST['ngayDang'] ?? date('Y-m-d H:i:s')
            );
        }
        header("Location: ?url=Post/show");
        exit();
    }

    /**
     * Xóa bài viết theo id
     * @param string $id
     * @return void
     */
    public function delete($id)
    {
        $this->requireAdminRole([1,3]);
        if ($id !== null)
        {
            $obj = new PostModel();
            $obj->delete("post", $id);
        }
        header("Location: ?url=Post/show");
        exit();
    }
}
