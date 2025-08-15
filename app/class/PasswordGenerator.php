<?php

namespace SlimApp;

class PasswordGenerator {

    public static function gen($length = 8) {
        // Define a string containing the possible characters for the password
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?';

        // Get the total length of the characters string
        $charactersLength = strlen($characters);

        // Initialize the password variable
        $password = '';

        // Generate a password of the requested length
        for ($i = 0; $i < $length; $i++) {
            // Choose a random character from the $characters string
            $password .= $characters[random_int(0, $charactersLength - 1)];
        }

        // Return the generated password
        return $password;
    }

}
