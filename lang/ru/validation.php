<?php

return [
    'attributes' => [
        'search' => 'поисковый запрос',
        'category' => 'категория',
        'difficulty' => 'сложность',
        'activity' => 'активность',
        'uvb' => 'потребность в УФ',
    ],

    'string' => 'Поле «:attribute» должно быть строкой.',
    'in' => 'Неверное значение поля «:attribute».',
    'exists' => 'Выбранное значение поля «:attribute» не найдено.',

    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'image' => 'Поле «:attribute» должно быть изображением.',
    'mimes' => 'Поле «:attribute» должно быть файлом одного из типов: :values.',
    'boolean' => 'Поле «:attribute» должно быть истинным или ложным.',
    'array' => 'Поле «:attribute» должно быть списком.',

    'min' => [
        'numeric' => 'Поле «:attribute» должно быть не меньше :min.',
        'string' => 'Поле «:attribute» должно содержать не меньше :min символов.',
        'array' => 'Поле «:attribute» должно содержать не меньше :min элементов.',
        'file' => 'Поле «:attribute» должно весить не меньше :min килобайт.',
    ],
    'max' => [
        'numeric' => 'Поле «:attribute» не должно превышать :max.',
        'string' => 'Поле «:attribute» не должно превышать :max символов.',
        'array' => 'Поле «:attribute» не должно содержать больше :max элементов.',
        'file' => 'Поле «:attribute» не должно весить больше :max килобайт.',
    ],
    'gte' => [
        'numeric' => 'Поле «:attribute» должно быть больше или равно :value.',
        'array' => 'Поле «:attribute» должно содержать минимум :value элементов.',
    ],
    'lte' => [
        'numeric' => 'Поле «:attribute» должно быть меньше или равно :value.',
        'array' => 'Поле «:attribute» не должно содержать больше :value элементов.',
    ],
    'regex' => 'Поле «:attribute» имеет неверный формат.',
    'required' => 'Поле «:attribute» обязательно для заполнения.',
    'unique' => 'Такое значение поля «:attribute» уже занято.',
];
