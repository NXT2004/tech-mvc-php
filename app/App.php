<?php

class App{
    protected $controller = 'Home';
    protected $action = 'show';
    protected $params;

    /**
     * App constructor: xử lý URL, nạp controller, gọi action
     */
    public function __construct()
    {
        $arr = $this->urlProcess();

        if (file_exists('./controllers/'.$arr[0].'.php'))
        {
            $this->controller = $arr[0];
        }
        require_once './controllers/'.$this->controller.'.php';
        unset($arr[0]);
        $this->controller = new $this->controller;

        if (isset($arr[1]))
        {
            if (method_exists($this->controller, $arr[1]))
            {
                $this->action = $arr[1];
            }
        }
        unset($arr[1]);

        $this->params = $arr ? array_values($arr) : array();
        call_user_func_array([$this->controller, $this->action], $this->params);
        //var_dump($arr);
    }

    /**
     * Tách URL thành mảng các phần để xử lý controller/action/params
     * @return array
     */
    public function urlProcess()
    {
        if (isset($_GET['url']))
        {
            return explode("/", filter_var(trim($_GET['url'],"/")));
        }
        else
        {
            return explode("/", filter_var(trim('Home/show/main',"/")));
        }
    }
}