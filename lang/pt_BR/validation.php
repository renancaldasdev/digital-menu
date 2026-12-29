<?php

declare(strict_types=1);

// Only the rules the app uses; the others fall back to English.
return [
    'confirmed' => 'A confirmação não confere.',
    'current_password' => 'A senha está incorreta.',
    'email' => 'Informe um e-mail válido.',
    'max' => [
        'string' => 'Use no máximo :max caracteres.',
    ],
    'min' => [
        'string' => 'Use pelo menos :min caracteres.',
    ],
    'password' => [
        'letters' => 'A senha precisa ter pelo menos uma letra.',
        'mixed' => 'A senha precisa ter letras maiúsculas e minúsculas.',
        'numbers' => 'A senha precisa ter pelo menos um número.',
        'symbols' => 'A senha precisa ter pelo menos um símbolo.',
        'uncompromised' => 'Esta senha apareceu em um vazamento de dados. Escolha outra.',
    ],
    'required' => 'Preencha este campo.',
    'string' => 'Informe um texto válido.',
    'unique' => 'Já existe um cadastro com esse valor.',

    'custom' => [
        'email' => [
            'unique' => 'Já existe uma conta com esse e-mail.',
        ],
        'slug' => [
            'not_in' => 'Este endereço é reservado. Escolha outro.',
            'regex' => 'Use só letras minúsculas, números e hífens, sem hífen no começo ou no fim.',
            'unique' => 'Este endereço já está em uso. Escolha outro.',
        ],
        'whatsapp' => [
            'digits_between' => 'Informe o WhatsApp com DDD, por exemplo (11) 91234-5678.',
        ],
    ],
];
