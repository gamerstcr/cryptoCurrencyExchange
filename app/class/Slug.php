<?php

namespace SlimApp;

use Respect\Validation\Validator as v;

use RedBeanPHP\Facade as R;

use Exception;

Class Slug{

    public $slug = NULL;

    public $translit  = array(
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
        'е' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y',
        'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
        'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh',
        'щ' => 'shch', 'ь' => '', 'ы' => 'y', 'ъ' => '',
        'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D',
        'Е' => 'E', 'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I', 'Й' => 'Y',
        'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O',
        'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U',
        'Ф' => 'F', 'Х' => 'Kh', 'Ц' => 'Ts', 'Ч' => 'Ch', 'Ш' => 'Sh',
        'Щ' => 'Shch', 'Ь' => '', 'Ы' => 'Y', 'Ъ' => '',
        'і' => 'i', 'І' => 'I', 'ї' => 'yi', 'Ї' => 'Yi', 'є' => 'ye', 'Є' => 'Ye',
        'ё' => 'yo', 'Ё' => 'Yo', "я" => "ya", "Я" => "ya"
    );

    public function preventColision($table){
        $fRow = R::findOne($table, "slug = :slug", [":slug" => $this->slug]);
        if(!empty($fRow->id)){
            $updatedSlug = $this->generator(uniqid()."-".$this->slug);
            return $this->preventColision($table, $updatedSlug);
        }
        return $this->slug;
    }

    public function generator($val){
        $val = trim($val);
        // Заменяем пробелы и другие символы на дефисы
        $val = preg_replace('/[^a-zA-Z0-9а-яА-ЯіІїЇєЄёЁ]+/u', '-', $val);
        $val = strtr($val, $this->translit);
        // Удаляем повторяющиеся дефисы
        $val = preg_replace('/-+/', '-', $val);
        // Удаляем дефисы в начале и конце строки
        $val = trim($val, '-');
        // Приводим к нижнему регистру
        $this->slug = strtolower($val);

        return $this->slug;
    }

    public static function new($table, $text){
        // prevent trim NULL val err
        if($text == NULL){
            return false;
        }
        $slug = new Slug();
        $slug -> generator($text);
        return $slug -> preventColision($table);
    }

}