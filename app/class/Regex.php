<?php

namespace SlimApp;

class Regex {

    // Функция для правильного разделения регулярных выражений по запятой
    public static function split($input) {
        $parts = [];
        $buffer = '';
        $inCurlyBraces = false;

        // Проход по каждому символу строки
        for ($i = 0; $i < strlen($input); $i++) {
            $char = $input[$i];

            if ($char === '{') {
                $inCurlyBraces = true; // Внутри фигурных скобок
            } elseif ($char === '}') {
                $inCurlyBraces = false; // Вышли из фигурных скобок
            }

            if ($char === ',' && !$inCurlyBraces) {
                // Разделяем по запятой, если не внутри фигурных скобок
                $parts[] = trim($buffer);
                $buffer = '';
            } else {
                // Добавляем символ в буфер
                $buffer .= $char;
            }
        }

        // Добавляем последний буфер в массив
        if ($buffer !== '') {
            $parts[] = trim($buffer);
        }

        return $parts;
    }
}