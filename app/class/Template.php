<?php

namespace SlimApp;

use RedBeanPHP\Facade as R;

class Template
{

    public static function part(string $page, array $bodyContentArray = []): string
    {

        $loader = new \Twig\Loader\FilesystemLoader('../app/templates/public/');
        $twig = new \Twig\Environment($loader);

        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        $bodyContentArray["path"] = $path;

        if(isset($_SESSION["user"]["id"])){
            $userSettings = R::findOne("usersettings", "user_id = :user_id", [":user_id" => $_SESSION["user"]["id"]]);
            $bodyContentArray["userSettings"] = $userSettings;
        }

        return $twig->render($page . '.html.twig', $bodyContentArray);
       
    }

    public static function render(string $page, array $bodyContentArray = []): string
    {
        $title = $bodyContentArray['title'] ?? null;
        $seo = $bodyContentArray['seo'] ?? null;
        $script = $bodyContentArray['script'] ?? null;

        $loader = new \Twig\Loader\FilesystemLoader('../app/templates/public/');
        $twig = new \Twig\Environment($loader);

        $bodyContentArray['get'] = $_GET;

        $head = $twig->render('head.html.twig', [
            'title' => $title,
            'seo' => $seo,
        ]);

        $nav = $twig->render('nav.html.twig', [
            "get" => $_GET
        ]);

        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        $bodyContentArray["path"] = $path;

        $bodyContentArray["session"] = $_SESSION;
        
        if(isset($_SESSION["user"]["id"])){
            $userSettings = R::findOne("usersettings", "user_id = :user_id", [":user_id" => $_SESSION["user"]["id"]]);
            $bodyContentArray["userSettings"] = $userSettings;
        }

        $body = $twig->render($page . '.html.twig', $bodyContentArray);
        $footer = $twig->render('footer.html.twig');

        return $twig->render(
            'template.html.twig',
            [
                'nav' => $nav,
                'body_content' => $body,
                'head' => $head,
                'script' => $script,
                'footer' => $footer,
            ]
        );
    }

    public static function renderAdmin(string $page, array $bodyContentArray = []): string
    {
        $title = $bodyContentArray['title'] ?? null;
        $script = $bodyContentArray['script'] ?? null;

        $bodyContentArray["g_recaptcha_data_sitekey"] = null;

        $loader = new \Twig\Loader\FilesystemLoader('../app/templates/admin/');
        $twig = new \Twig\Environment($loader);

        if(!empty($_ENV["G_RECAPTCHA_PUBLIC_KEY"])){
            $bodyContentArray["g_recaptcha_data_sitekey"] = $_ENV["G_RECAPTCHA_PUBLIC_KEY"];
        }

        $show_nav = true;
        if($page == "login"){
            $show_nav = false;
        }

        $head = $twig->render('head.html.twig', ["title" => $title, "show_nav" => $show_nav]);

        $body = $twig->render($page . '.html.twig', $bodyContentArray);

        return $twig->render(
            'template.html.twig',
            [
                'body' => $body,
                'head' => @$head,
                'script' => @$script,
            ]
        );
    }

    public static function renderAdminOnlyContent(string$page, array$bodyContentArray=[]): string
    {
        if (!User::is_admin_auth()) {
            return '';
        }

        $loader = new FilesystemLoader('app/templates/');
        $twig = new Environment($loader);

        return $twig->render($page . '.html.twig', $bodyContentArray);
    }
}