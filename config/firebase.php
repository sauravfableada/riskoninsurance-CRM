<?php

$credentials = env('FIREBASE_CREDENTIALS');

if (is_string($credentials) && $credentials !== '' && !preg_match('~^(?:[A-Za-z]:)?/~', str_replace('\\', '/', $credentials))) {
    $credentials = base_path($credentials);
}

return [
    'credentials' => $credentials,
    'vapid_key' => 'BK5WjSxcpORCW0D6SU3PLIEKRcp6JuEn00QTEHQgVbODj0tUThB_Sgjnhq115_JivzADnPz6Gle70VZl8GAimn0',
    'web' => [
        'apiKey' => 'AIzaSyDYFV2RtoyVjyGv5wS38A3GsCP1f_Y1hsI',
        'authDomain' => 'riskon-app-cd68f.firebaseapp.com',
        'projectId' => 'riskon-app-cd68f',
        'messagingSenderId' => '255663019522',
        'appId' => '1:255663019522:web:0b81e7d71c10de9334f91b',
    ],
];
